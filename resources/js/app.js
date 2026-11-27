import './ui';

// Page modules load only where they are needed (keeps face models off other pages).
const pages = {
    'sale-create': () => import('./pages/sale-create'),
    'sale-show': () => import('./pages/qr-render'),
    checkpoint: () => import('./pages/qr-scan'),
    face: () => import('./pages/face'),
};

const page = document.body.dataset.page;
if (page && pages[page]) {
    pages[page]();
}
