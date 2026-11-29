/* =========================================================
   js/contact.js — Contact page (html/contact.html)
   ---------------------------------------------------------
   1. When the page opens, asks php/contact.php for a CSRF token
      and puts it in the hidden field of the form.
   2. Checks each field in the browser when the visitor leaves it,
      and shows a short message under the field (no pop-ups).
   3. When the form is sent, posts it to php/contact.php and shows
      the reply: a thank-you message, or the error under each field.
   The browser check is only for convenience. PHP validates everything
   again on the server (the real check) and saves the message.
========================================================= */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('inquiry-form');
  if (!form) return;

  const status = document.getElementById('contact-status');
  const tokenField = document.getElementById('csrf-token');
  const submitBtn = form.querySelector('button[type="submit"]');
  const fields = ['name', 'email', 'subject', 'message'];

  // 1. Get the CSRF token
  //    No PHP (the online preview on Vercel / GitHub Pages): messages can't be
  //    saved there, so the form explains that and the Send button is turned off.
  loadData('../php/contact.php')
    .then(data => { tokenField.value = data.token; })
    .catch(() => {
      showStatus(false, 'The contact form is not available on this online preview. It works on the full version of the website (XAMPP with PHP and MySQL).');
      submitBtn.disabled = true;
    });

  // Shows the blue (success, with a check mark) or red (error) message above the form
  function showStatus(ok, text) {
    status.className = 'flex items-start gap-3 mb-6 rounded-xl border-l-4 px-5 py-4 text-sm font-semibold ' +
      (ok ? 'bg-seaBlue/10 border-seaBlue text-seaBlue' : 'bg-deepRed/10 border-deepRed text-deepRed');
    status.setAttribute('role', ok ? 'status' : 'alert');
    status.textContent = '';
    const icon = document.createElement('span');
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = ok ? '\u2713' : '!';          // check mark or "!"
    const message = document.createElement('span');
    message.textContent = text;                       // textContent = always plain text (safe)
    status.append(icon, message);
  }

  // Shows or clears the error under ONE field
  function setFieldError(name, message) {
    const input = form.querySelector(`[name="${name}"]`);
    const errorText = document.getElementById(`${name}-error`);
    input.classList.toggle('is-invalid', Boolean(message));
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    errorText.textContent = message || '';
    errorText.classList.toggle('hidden', !message);
  }

  // Shows or clears the errors under every field (errors = { email: '...', ... })
  function showFieldErrors(errors) {
    fields.forEach(name => setFieldError(name, errors[name]));
  }

  // Browser check for one field. Same messages as php/contact.php.
  function checkField(name) {
    const value = form.querySelector(`[name="${name}"]`).value.trim();
    if (name === 'name' && !value) return 'Enter your name.';
    if (name === 'email' && !value) return 'Enter your email address.';
    if (name === 'email' && !/^\S+@\S+\.\S+$/.test(value)) return 'Enter a valid email address, like name@example.com.';
    if (name === 'message' && !value) return 'Write your message.';
    return '';
  }

  // Check a field when the visitor leaves it, and clear the error while they fix it
  fields.forEach(name => {
    const input = form.querySelector(`[name="${name}"]`);
    input.addEventListener('blur', () => {
      if (input.value.trim() || input.classList.contains('is-invalid')) setFieldError(name, checkField(name));
    });
    input.addEventListener('input', () => {
      if (input.classList.contains('is-invalid')) setFieldError(name, checkField(name));
    });
  });

  // 3. Send the form
  form.addEventListener('submit', async e => {
    e.preventDefault(); // send it with fetch instead of reloading the page

    // Browser check first: show every problem and put the cursor on the first one
    const errors = {};
    fields.forEach(name => { const message = checkField(name); if (message) errors[name] = message; });
    showFieldErrors(errors);
    const firstProblem = fields.find(name => errors[name]);
    if (firstProblem) {
      showStatus(false, "Your message wasn't sent. Please fix the highlighted fields below.");
      form.querySelector(`[name="${firstProblem}"]`).focus();
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending…';

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(form),
      });
      const result = await response.json();

      showFieldErrors(result.errors || {});
      showStatus(result.ok, result.message);
      const serverProblem = fields.find(name => (result.errors || {})[name]);
      if (serverProblem) form.querySelector(`[name="${serverProblem}"]`).focus();

      if (result.ok) {
        const token = tokenField.value;
        form.reset();
        tokenField.value = token; // keep the token for another message
      }
    } catch (error) {
      showStatus(false, 'Your message could not be sent. Check your connection and try again.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Send Message';
      status.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
});
