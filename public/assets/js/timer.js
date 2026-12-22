(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var timer=document.getElementById('mock-timer'), form=document.getElementById('mock-form');
    if (!timer || !form) return;
    var end=Date.now()+Number(timer.dataset.remaining || 0)*1000;
    var status=document.getElementById('mock-save-status');
    var pending=Promise.resolve();
    form.addEventListener('change',function (event) {
      var input=event.target, match=/^answers\[(\d+)\]$/.exec(input.name);
      if (!match) return;
      var body=new URLSearchParams();
      body.set('_csrf',form.elements['_csrf'].value);
      body.set('session',form.elements['session'].value);
      body.set('question',match[1]); body.set('selected',input.value);
      status.textContent='Saving…';
      pending=pending.then(function () {
        return fetch(form.dataset.saveUrl,{method:'POST',body:body,credentials:'same-origin'})
          .then(function (r) { if (!r.ok) throw new Error('Save failed'); return r.json(); })
          .then(function () { status.textContent='Answer saved.'; })
          .catch(function () { status.textContent='Answer could not be saved. Submit before the deadline or reconnect.'; });
      });
    });
    function pad(n) { return String(n).padStart(2,'0'); }
    function tick() {
      var left=Math.max(0,Math.ceil((end-Date.now())/1000));
      timer.textContent=(left>=3600 ? pad(Math.floor(left/3600))+':' : '')+
        pad(Math.floor(left/60)%60)+':'+pad(left%60);
      if (left<=300) timer.classList.add('danger');
      if (left===0) { clearInterval(interval); form.submit(); }
    }
    var interval=setInterval(tick,250); tick();
  });
})();
