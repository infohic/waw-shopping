(function ($) {
  if (!$.type) {
    $.type = function (obj) {
      if (obj === null) return "null";
      if (Array.isArray(obj)) return "array";
      return typeof obj;
    };
  }
})(jQuery);