
import './bootstrap';
import './echo';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Di perangkat sentuh, kunci pembesaran layar (pinch zoom) supaya tampilan
// tetap seperti aplikasi. iOS Safari mengabaikan user-scalable=no, jadi
// gesture bawaan WebKit juga dicegah. Scroll dan ketukan tetap normal.
if (window.matchMedia('(pointer: coarse)').matches) {
    ['gesturestart', 'gesturechange', 'gestureend'].forEach((nama) => {
        document.addEventListener(nama, (event) => event.preventDefault(), { passive: false });
    });
}
