// Standard Laravel bootstrap file. If not present, you can create a minimal one.
import _ from 'lodash';
window._ = _;

try {
    // Optional: axios can be used for other needs
    window.axios = (await import('axios')).default;
    window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
} catch (e) {}