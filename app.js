// live pet search
document.querySelectorAll('input[data-filter]').forEach(function (i) {
  i.addEventListener('input', function () {
    var q = i.value.toLowerCase();
    document.querySelectorAll('.pet').forEach(function (c) { c.style.display = c.dataset.text.indexOf(q) > -1 ? '' : 'none'; });
  });
});
// success messages fade away
document.querySelectorAll('.msg.ok').forEach(function (m) {
  setTimeout(function () { m.style.transition = 'opacity .6s'; m.style.opacity = '0'; setTimeout(function () { m.remove(); }, 600); }, 5000);
});
