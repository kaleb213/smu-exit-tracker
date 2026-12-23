/* Keep subject and topic selections together until the filter is submitted. */
(function () {
  var form = document.getElementById('question-filters');
  if (!form) return;
  var subject = form.querySelector('[name="subject"]');
  var topic = form.querySelector('[name="topic"]');
  if (!subject || !topic) return;

  function updateTopics(reset) {
    if (reset) topic.value = '';
    Array.prototype.forEach.call(topic.options, function (option) {
      if (!option.value) return;
      var matches = !subject.value || option.dataset.subject === subject.value;
      option.hidden = !matches;
      option.disabled = !matches;
      if (!matches && option.selected) topic.value = '';
    });
  }
  subject.addEventListener('change', function () { updateTopics(true); });
  updateTopics(false);
})();
