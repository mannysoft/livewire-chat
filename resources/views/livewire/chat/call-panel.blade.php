<div x-data="callPanel({
        conversationId: {{ $conversationId }},
        sendSignal: (type, data) => $wire.sendSignal(type, data),
        onStartRecord: () => window.Livewire.dispatch('startCallRecord'),
        onActive: () => window.Livewire.dispatch('markCallActive'),
        onEndRecord: () => window.Livewire.dispatch('endCallRecord'),
    })" class="flex items-center gap-2">
    <button class="px-3 py-2 rounded-md text-white"
        :class="inCall ? 'bg-red-600' : 'bg-green-600'"
        @click="toggleCall">
        <template x-if="!inCall">
            <span>Start Voice Call</span>
        </template>
        <template x-if="inCall">
            <span>End Call</span>
        </template>
    </button>

    <div x-show="inCall" class="ml-2 text-xs text-gray-600">
        <span x-text="status"></span>
    </div>

    <template x-if="inCall">
        <div class="hidden">
            <audio x-ref="local" autoplay playsinline muted></audio>
            <audio x-ref="remote" autoplay playsinline></audio>
        </div>
    </template>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('callPanel', (ctx) => ({
        inCall: false,
        status: 'Idle',
        pc: null,
        localStream: null,
        remoteStream: null,
        conversationId: ctx.conversationId,
        sendSignal: ctx.sendSignal,
        onStartRecord: ctx.onStartRecord,
        onActive: ctx.onActive,
        onEndRecord: ctx.onEndRecord,

        async toggleCall() {
            if (this.inCall) {
                await this.hangup();
            } else {
                await this.startCall();
            }
        },

        async startCall() {
            this.inCall = true;
            this.status = 'Starting...';
            this.onStartRecord();

            await this.setupPeer();

            const offer = await this.pc.createOffer();
            await this.pc.setLocalDescription(offer);

            this.sendSignal('offer', { sdp: offer.sdp, type: offer.type });
            this.status = 'Calling...';
        },

        async acceptOffer(offer) {
            if (!this.pc) {
                await this.setupPeer();
            }
            await this.pc.setRemoteDescription(new RTCSessionDescription(offer));
            const answer = await this.pc.createAnswer();
            await this.pc.setLocalDescription(answer);
            this.sendSignal('answer', { sdp: answer.sdp, type: answer.type });
            this.status = 'Connected';
            this.onActive();
        },

        async acceptAnswer(answer) {
            if (!this.pc) return;
            await this.pc.setRemoteDescription(new RTCSessionDescription(answer));
            this.status = 'Connected';
            this.onActive();
        },

        async addIceCandidate(candidate) {
            if (this.pc && candidate) {
                try {
                    await this.pc.addIceCandidate(candidate);
                } catch (e) {
                    console.error('ICE error', e);
                }
            }
        },

        async setupPeer() {
            this.pc = new RTCPeerConnection({
                iceServers: [
                    { urls: 'stun:stun.l.google.com:19302' },
                ]
            });

            this.pc.onicecandidate = (e) => {
                if (e.candidate) {
                    this.sendSignal('candidate', e.candidate.toJSON());
                }
            };

            this.pc.onconnectionstatechange = () => {
                if (this.pc.connectionState === 'disconnected' || this.pc.connectionState === 'failed') {
                    this.hangup();
                }
            };

            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            this.$refs.local.srcObject = this.localStream;
            this.localStream.getTracks().forEach(t => this.pc.addTrack(t, this.localStream));

            this.remoteStream = new MediaStream();
            this.$refs.remote.srcObject = this.remoteStream;

            this.pc.ontrack = (event) => {
                event.streams[0].getTracks().forEach(t => this.remoteStream.addTrack(t));
            };

            window.addEventListener('chat:call-signal', async (e) => {
                const { type, from, data } = e.detail || {};
                // Ignore our own signals implicitly (server broadcasts to others)
                if (type === 'offer') {
                    await this.acceptOffer(data);
                } else if (type === 'answer') {
                    await this.acceptAnswer(data);
                } else if (type === 'candidate') {
                    await this.addIceCandidate(data);
                } else if (type === 'hangup') {
                    await this.hangup(false);
                }
            }, { once: false });
        },

        async hangup(send = true) {
            if (!this.inCall) return;
            this.inCall = false;
            this.status = 'Ending call...';

            if (send) {
                this.sendSignal('hangup', {});
            }

            if (this.localStream) {
                this.localStream.getTracks().forEach(t => t.stop());
                this.localStream = null;
            }
            if (this.pc) {
                try { this.pc.close(); } catch {}
                this.pc = null;
            }

            this.onEndRecord();
            this.status = 'Idle';
        },
    }))
});
</script>