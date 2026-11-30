/* Efekto: WooCommerce AddToCart for AJAX (shop pages) and block (Store API) add-to-cart buttons. */
(function (w, d) {
  var cfg = w.efektoWoo || {};
  var last = 0;
  function send(id) {
    if (!w.fbq) return;
    var t = Date.now();
    if (t - last < 1500) return;
    last = t;
    var data = { content_type: 'product', currency: cfg.currency || undefined };
    if (id) data.content_ids = [String(id)];
    w.fbq('track', 'AddToCart', data);
    // 1.0.2: the same add to cart for the store's Google Ads account (Efekto loader; queued until it loads)
    if (w.efkG) w.efkG('cart', { currency: data.currency });
  }
  function hook() {
    var $ = w.jQuery;
    if ($ && !hook.on) {
      hook.on = 1;
      $(d.body).on('added_to_cart', function (e, fragments, hash, $btn) {
        var id = $btn && $btn.data ? $btn.data('product_sku') || $btn.data('product_id') : '';
        send(id);
      });
    }
  }
  d.body ? hook() : d.addEventListener('DOMContentLoaded', hook);
  w.addEventListener('load', hook);
  d.addEventListener('wc-blocks_added_to_cart', function () { send(''); });
})(window, document);
