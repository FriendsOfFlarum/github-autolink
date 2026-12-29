matches.forEach(function (m) {
  var tag = addSelfClosingTag(config.tagName, m[0][1], m[0][0].length, config.priority);

  config.captures.forEach(function (name, i) {
    var value = m[i + 1] ? m[i + 1][0] : '';

    if (value) {
      tag.setAttribute(name, value);
    }
  });
});
