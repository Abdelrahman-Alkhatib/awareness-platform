'use strict';
const form = document.getElementById('exam'), say = (id, text) => { document.getElementById(id).textContent = text; };
const ends = Date.now() + Number(form.dataset.left) * 1000, token = form.elements.token.value;
const save = async (question, choice, tries = 3) => {
  try {
    const r = await fetch('exam.php', { method: 'POST', body: new URLSearchParams({ token, do: 'save', question, choice }) });
    if (!r.ok) throw new Error();
    say('saved', 'Saved');
  } catch {
    if (tries > 1) { say('saved', 'Saving again'); setTimeout(() => save(question, choice, tries - 1), 1500); } else say('saved', 'Not saved. Your answers are sent again when you finish.');
  }
};
form.addEventListener('change', (e) => { say('count', `${form.querySelectorAll('input[type=radio]:checked').length} of ${form.querySelectorAll('fieldset').length} answered`); save(e.target.name, e.target.value); });
const tick = () => {
  const left = Math.max(0, Math.round((ends - Date.now()) / 1000));
  say('clock', `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')} left`);
  document.getElementById('clock').classList.toggle('late', left < 120);
  if (left) setTimeout(tick, 1000); else form.submit();
};
tick();
