// Simple mesh WebRTC audio for presence-conversation.{id}
// Signaling via Echo presence channel whisper events
(function () {
  const peers = {}; // { userId: RTCPeerConnection }
  let localStream = null;
  const channels = {}; // { conversationId: EchoPresenceChannel }
  const memberLists = {}; // { conversationId: [members] }

  function createAudioEl(id) {
    const el = document.createElement('audio');
    el.id = `remote-${id}`;
    el.autoplay = true;
    document.getElementById('remoteAudios')?.appendChild(el);
    return el;
  }

  function removeAudioEl(id) {
    document.getElementById(`remote-${id}`)?.remove();
  }

  function getOrCreatePeer(userId, onIceCandidate) {
    if (peers[userId]) return peers[userId];
    const pc = new RTCPeerConnection({
      iceServers: [
        { urls: ['stun:stun.l.google.com:19302'] },
      ]
    });
    pc.onicecandidate = (e) => {
      if (e.candidate) onIceCandidate(e.candidate);
    };
    pc.ontrack = (e) => {
      const el = document.getElementById(`remote-${userId}`) || createAudioEl(userId);
      el.srcObject = e.streams[0];
    };
    peers[userId] = pc;
    return pc;
  }

  async function addLocalTracks(pc) {
    if (!localStream) return;
    localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
  }

  async function startAudio(conversationId) {
    if (!localStream) {
      localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
      const localAudio = document.getElementById('localAudio');
      if (localAudio) localAudio.srcObject = localStream;
    }

    // Offer to all current members
    const members = (memberLists[conversationId] || []).map(m => m.id).filter(Boolean);
    for (const uid of members) {
      if (window.AppUserId && uid === window.AppUserId) continue;
      await negotiateOffer(conversationId, uid);
    }
  }

  async function endCall(conversationId) {
    Object.entries(peers).forEach(([uid, pc]) => {
      try { pc.getSenders().forEach(s => s.track && s.track.stop()); } catch {}
      try { pc.close(); } catch {}
      delete peers[uid];
      removeAudioEl(uid);
    });
    if (localStream) {
      localStream.getTracks().forEach(t => t.stop());
      localStream = null;
      const localAudio = document.getElementById('localAudio');
      if (localAudio) localAudio.srcObject = null;
    }
    // Inform others to clean up if needed (optional)
  }

  function setMuted(muted) {
    if (!localStream) return;
    localStream.getAudioTracks().forEach(t => t.enabled = !muted);
  }

  async function negotiateOffer(conversationId, remoteUserId) {
    const channel = channels[conversationId];
    if (!channel) return;

    const pc = getOrCreatePeer(remoteUserId, (candidate) => {
      channel.whisper('webrtc', {
        type: 'ice-candidate',
        to: remoteUserId,
        from: window.AppUserId,
        candidate,
      });
    });

    await addLocalTracks(pc);

    const offer = await pc.createOffer();
    await pc.setLocalDescription(offer);

    channel.whisper('webrtc', {
      type: 'offer',
      to: remoteUserId,
      from: window.AppUserId,
      sdp: offer.sdp
    });
  }

  async function handleOffer(conversationId, fromUserId, sdp) {
    const channel = channels[conversationId];
    const pc = getOrCreatePeer(fromUserId, (candidate) => {
      channel.whisper('webrtc', {
        type: 'ice-candidate',
        to: fromUserId,
        from: window.AppUserId,
        candidate,
      });
    });

    if (!localStream) {
      try {
        localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
        const localAudio = document.getElementById('localAudio');
        if (localAudio) localAudio.srcObject = localStream;
      } catch (e) {
        console.error('Microphone permission denied', e);
        return;
      }
    }

    await addLocalTracks(pc);

    await pc.setRemoteDescription({ type: 'offer', sdp });
    const answer = await pc.createAnswer();
    await pc.setLocalDescription(answer);

    channel.whisper('webrtc', {
      type: 'answer',
      to: fromUserId,
      from: window.AppUserId,
      sdp: answer.sdp
    });
  }

  async function handleAnswer(fromUserId, sdp) {
    const pc = peers[fromUserId];
    if (!pc) return;
    await pc.setRemoteDescription({ type: 'answer', sdp });
  }

  async function handleIceCandidate(fromUserId, candidate) {
    const pc = peers[fromUserId];
    if (!pc) return;
    try {
      await pc.addIceCandidate(candidate);
    } catch (e) {
      console.error('Error adding ICE candidate', e);
    }
  }

  function joinConversation(conversationId, userId, key, cluster) {
    window.AppUserId = userId;
    if (!window.makeEcho) return;
    if (channels[conversationId]) return;

    const echo = window.makeEcho(key, cluster);
    const channelName = `presence-conversation.${conversationId}`;

    const ch = echo.join(channelName)
      .here((members) => {
        memberLists[conversationId] = members;
        window.dispatchEvent(new CustomEvent('chat:broadcast', { detail: { type: 'presence', members } }));
      })
      .joining((member) => {
        memberLists[conversationId] = [...(memberLists[conversationId] || []), member];
        window.dispatchEvent(new CustomEvent('chat:broadcast', { detail: { type: 'joining', member } }));
      })
      .leaving((member) => {
        memberLists[conversationId] = (memberLists[conversationId] || []).filter(m => m.id !== member.id);
        // Clean up peer if any
        if (peers[member.id]) {
          try { peers[member.id].close(); } catch {}
          delete peers[member.id];
          removeAudioEl(member.id);
        }
        window.dispatchEvent(new CustomEvent('chat:broadcast', { detail: { type: 'leaving', member } }));
      })
      .listenForWhisper('webrtc', async (payload) => {
        const { type, to, from } = payload || {};
        if (!type) return;
        if (to && to !== userId) return;

        if (type === 'offer') {
          await handleOffer(conversationId, from, payload.sdp);
        } else if (type === 'answer') {
          await handleAnswer(from, payload.sdp);
        } else if (type === 'ice-candidate') {
          await handleIceCandidate(from, payload.candidate);
        }
      })
      .listenForWhisper('message', () => {
        if (window.Livewire) window.Livewire.dispatch('chat:refresh');
        setTimeout(() => window.dispatchEvent(new Event('chat-scroll-bottom')), 50);
      })
      .listenForWhisper('thread', () => {
        if (window.Livewire) window.Livewire.dispatch('chat:refresh');
        setTimeout(() => window.dispatchEvent(new Event('chat-scroll-thread-bottom')), 50);
      });

    channels[conversationId] = ch;
  }

  function whisper(conversationId, event, payload) {
    channels[conversationId]?.whisper(event, payload);
  }

  function members(conversationId) {
    return memberLists[conversationId] || [];
  }

  window.ChatRTC = {
    joinConversation,
    startAudio,
    endCall,
    setMuted,
    whisper,
    members,
  };
})();