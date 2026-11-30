'use strict';
document.querySelector('[data-editorial-announcement-close]')?.addEventListener('click',event=>event.currentTarget.closest('.editorial-announcement').remove());
