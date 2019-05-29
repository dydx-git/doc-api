importScripts('https://storage.googleapis.com/workbox-cdn/releases/4.3.1/workbox-sw.js');

workbox.routing.registerRoute(
  new RegExp('.*\.js'),
  new workbox.strategies.StaleWhileRevalidate({
    cacheName: 'js-cache'
  })
);

workbox.routing.registerRoute(
  // Cache CSS files.
  /\.css$/,
  // Use cache but update in the background.
  new workbox.strategies.StaleWhileRevalidate({
    // Use a custom cache name.
    cacheName: 'css-cache',
  })
);

workbox.routing.registerRoute(
  // Cache CSS files.
  /\.html.php$/,
  // Use cache but update in the background.
  new workbox.strategies.StaleWhileRevalidate({
    // Use a custom cache name.
    cacheName: 'template-cache',
  })
);

workbox.routing.registerRoute(
  // Cache image files.
  /\.(?:png|jpg|jpeg|svg|gif)$/,
  // Use the cache if it's available.
  new workbox.strategies.CacheFirst({
    // Use a custom cache name.
    cacheName: 'image-cache',
    plugins: [
      new workbox.expiration.Plugin({
        // Cache only 20 images.
        maxEntries: 20,
        // Cache for a maximum of a week.
        maxAgeSeconds: 7 * 24 * 60 * 60,
      })
    ],
  })
);	

workbox.precaching.precacheAndRoute([
  {
    "url": "css/invoice.css",
    "revision": "02198f84cfd2e9c4c85b9a689da6dc3f"
  },
  {
    "url": "css/invoice/bww.css",
    "revision": "6d7646a9de3dff72c613a5fe87783322"
  },
  {
    "url": "css/invoice/itec.css",
    "revision": "c8a4c72d4fa49311dca7e5eb1a1ca98c"
  },
  {
    "url": "css/nprogress.css",
    "revision": "3897bb7ca9639d17f4b8c88cbe726cfc"
  },
  {
    "url": "css/revenue.css",
    "revision": "5a65a94a16ad66d11a15b7bfc8d31f7c"
  },
  {
    "url": "css/style.css",
    "revision": "ddc0fe00455120142f0d945e0291274e"
  },
  {
    "url": "img/0.svg",
    "revision": "1a17e5405d42d147d9c03cf007544e1b"
  },
  {
    "url": "img/1.svg",
    "revision": "6c006404457cac93ca033fda908d66fe"
  },
  {
    "url": "img/bww-logo.png",
    "revision": "003ac4f0fbce7ec81dd0b0357d1b4fc3"
  },
  {
    "url": "img/doc-logo.png",
    "revision": "8f24b32dcdeb6a00f738e509f3c6a6cf"
  },
  {
    "url": "img/rush/0.svg",
    "revision": "84061b3e439cdb64dba494fda6c41f8d"
  },
  {
    "url": "img/rush/1.svg",
    "revision": "7a03d67d1a2f20e881be5ee8a4c5842a"
  },
  {
    "url": "img/tt.png",
    "revision": "ff7808b91c7e5c9f4961baf133e7e2b5"
  },
  {
    "url": "index.html.php",
    "revision": "fcab49e54c761e5de27428573b9e425d"
  },
  {
    "url": "index.php",
    "revision": "29073100ec6e1cdcdb264b400ab7ddb1"
  },
  {
    "url": "js/script.js",
    "revision": "d3ba52f02af554b3357b6035785374ed"
  },
  {
    "url": "js/statistics.js",
    "revision": "4d55f4121542f5142fb255bb40098c2a"
  },
  {
    "url": "js/svg-inject.min.js",
    "revision": "ce534c7a76f151fadd9725a845fa972d"
  },
  {
    "url": "public/favicon-32x32.png",
    "revision": "4b44f624a74f3f8750c0a1a1b444e2a2"
  },
  {
    "url": "public/home.php",
    "revision": "39cb0397a39c0ebab9a9b7a463f3d12c"
  },
  {
    "url": "public/views/all-collection.php",
    "revision": "8cf449a8380de4442dfb9c57c619f8f7"
  },
  {
    "url": "public/views/all-order.php",
    "revision": "420964f73a5352228a192e3d3e3c0da5"
  },
  {
    "url": "public/views/collection.php",
    "revision": "5c6c776851c998b6752717cc927cdd23"
  },
  {
    "url": "public/views/invoice.php",
    "revision": "41e2204e72fdb48ab7d46da28e05289c"
  },
  {
    "url": "public/views/pending-collection.php",
    "revision": "e4583d5eb491be408ebbcd2b4ef30f8a"
  },
  {
    "url": "public/views/stats/nonvisual-stats.php",
    "revision": "bea8ed7f2d881e33ba45b787e0a3c953"
  },
  {
    "url": "public/views/stats/visual-stats.php",
    "revision": "599660b4576dbfe23c75573db634f70a"
  },
  {
    "url": "templates/client/create.html.php",
    "revision": "b777d1c5137c6aa2662ca30e141c8745"
  },
  {
    "url": "templates/client/invoice/bww.html.php",
    "revision": "f093c83b761ce35e892921bed1b4983e"
  },
  {
    "url": "templates/client/invoice/itec.html.php",
    "revision": "1278b410960d7b5ec27ec705fb6a6a1f"
  },
  {
    "url": "templates/client/invoice/zero.html.php",
    "revision": "3d0c2d02d31dd3f54eb0045cdf9cc14b"
  },
  {
    "url": "templates/design/create.html.php",
    "revision": "22a3571dd7232fc282a99594f575663d"
  },
  {
    "url": "templates/design/update.html.php",
    "revision": "863cd4508f322103346969f283ecfe2e"
  },
  {
    "url": "templates/duplicate.html.php",
    "revision": "7aa7daca6c01491c553218824d300312"
  },
  {
    "url": "templates/home/clients.html.php",
    "revision": "e8a431d10be7a66107febdadd63d020f"
  },
  {
    "url": "templates/home/designs.html.php",
    "revision": "d97d92873bb120b6be33e5f01734fa06"
  },
  {
    "url": "templates/nav.html.php",
    "revision": "85f74b46ee716b06523b0d513759ebdf"
  },
  {
    "url": "templates/stats.html.php",
    "revision": "b3d234aef30219e15bda421af05146c7"
  }
]);