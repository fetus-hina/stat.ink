/*! Copyright (C) 2015-2026 AIZAWA Hina | MIT License */

($ => {
  const twemoji = window.twemoji;

  const options = {
    base: '/static-assets/twemoji/',
    className: 'emoji twemoji',
    ext: '.svg',
    folder: 'svg'
  };

  // @twemoji/api 17.0.3 does not parse these emoji with U+FE0F or a skin
  // tone modifier, which 17.0.2 does. Their ZWJ sequences are still parsed.
  const fallbackRegex = new RegExp(
    [
      '(?:',
      '[\\u{261D}\\u{26F7}\\u{26F9}\\u{270C}\\u{270D}\\u{1F3CB}\\u{1F3CC}\\u{1F574}\\u{1F575}\\u{1F590}]\\u{FE0F}',
      '|',
      '[\\u{261D}\\u{26F9}\\u{270C}\\u{270D}\\u{1F3CB}\\u{1F3CC}\\u{1F574}\\u{1F575}\\u{1F590}][\\u{1F3FB}-\\u{1F3FF}]',
      ')',
      '(?!\\u{200D})'
    ].join(''),
    'gu'
  );

  const createImage = emoji => {
    const img = document.createElement('img');
    img.className = options.className;
    img.draggable = false;
    img.alt = emoji;
    img.src = options.base + options.folder + '/' +
      twemoji.convert.toCodePoint(emoji.replace(/️/g, '')) +
      options.ext;
    img.onerror = function () {
      if (this.parentNode) {
        this.parentNode.replaceChild(document.createTextNode(this.alt), this);
      }
    };
    return img;
  };

  const replaceTextNode = node => {
    const text = node.nodeValue;
    const fragment = document.createDocumentFragment();
    let lastIndex = 0;
    for (const match of text.matchAll(fallbackRegex)) {
      if (match.index > lastIndex) {
        fragment.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
      }
      fragment.appendChild(createImage(match[0]));
      lastIndex = match.index + match[0].length;
    }

    if (lastIndex > 0) {
      if (lastIndex < text.length) {
        fragment.appendChild(document.createTextNode(text.slice(lastIndex)));
      }
      node.parentNode.replaceChild(fragment, node);
    }
  };

  const parseFallback = element => {
    const walker = document.createTreeWalker(element, window.NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
    }
    nodes.forEach(replaceTextNode);
  };

  $.fn.twemoji = function () {
    this.each(function () {
      // The fallback runs first; twemoji leaves the <img> elements as they are
      parseFallback(this);
      twemoji.parse(this, options);
    });

    return this;
  };
})(jQuery);
