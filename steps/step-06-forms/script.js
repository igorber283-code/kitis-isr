/* Шаг 06 · регистрация и вход. Контракт и правила — в README.md.
 * Помощники готовы, обработчики подключены — твоя работа: маска, валидация, хранилище. */

var USERS_KEY = 'kitis-de:users';
var SESSION_KEY = 'kitis-de:session';

/* --- готовые помощники --- */
function showError(name, msg) {
  var el = document.querySelector('[data-error-for="' + name + '"]');
  if (el) el.textContent = msg;
}
function clearErrors(form) {
  form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
}
function getUsers() {
  try { return JSON.parse(localStorage.getItem(USERS_KEY)) || []; } catch (e) { return []; }
}
function saveUsers(list) {
  localStorage.setItem(USERS_KEY, JSON.stringify(list));
}

var FIO_RE = /^[А-ЯЁа-яё-]+ [А-ЯЁа-яё-]+( [А-ЯЁа-яё-]+)?$/;
var PHONE_RE = /^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/;
var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
var PASS_RE = /^(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,}$/;

/* Маска: разделитель появляется только перед следующей цифрой, поэтому Backspace работает. */
document.getElementById('phone').addEventListener('input', function () {
  var d = this.value.replace(/\D/g, '').replace(/^[78]/, '').slice(0, 10);
  var result = '';
  if (d.length > 0) result = '+7(' + d.slice(0, 3);
  if (d.length > 3) result += ')-' + d.slice(3, 6);
  if (d.length > 6) result += '-' + d.slice(6, 8);
  if (d.length > 8) result += '-' + d.slice(8, 10);
  this.value = result;
});

document.getElementById('reg-form').addEventListener('submit', function (e) {
  e.preventDefault();
  clearErrors(this);
  var success = document.getElementById('reg-success');
  success.textContent = '';

  var user = {
    fio: document.getElementById('fio').value.trim().replace(/\s+/g, ' '),
    phone: document.getElementById('phone').value,
    email: document.getElementById('email').value.trim().toLowerCase(),
    password: document.getElementById('password').value
  };
  var repeat = document.getElementById('password2').value;
  var users = getUsers();
  var errors = {};

  if (!FIO_RE.test(user.fio)) errors.fio = 'Укажи 2–3 слова кириллицей';
  if (!PHONE_RE.test(user.phone)) errors.phone = 'Номер целиком: +7(XXX)-XXX-XX-XX';
  if (!EMAIL_RE.test(user.email)) errors.email = 'Неверный формат e-mail';
  else if (users.some(function (u) { return u.email === user.email; })) errors.email = 'Этот e-mail уже зарегистрирован';
  if (!PASS_RE.test(user.password)) errors.password = 'Не меньше 8 символов, буквы и цифры';
  if (repeat !== user.password) errors.password2 = 'Пароли не совпадают';

  Object.keys(errors).forEach(function (name) { showError(name, errors[name]); });
  if (Object.keys(errors).length) return;

  users.push(user); // учебный прототип: пароль открыто, на сервере так нельзя
  saveUsers(users);
  this.reset();
  success.textContent = 'Готово! Теперь войди';
});

document.getElementById('login-form').addEventListener('submit', function (e) {
  e.preventDefault();
  var message = document.getElementById('login-error');
  message.textContent = '';
  message.className = 'field-error';

  var email = document.getElementById('login-email').value.trim().toLowerCase();
  var password = document.getElementById('login-password').value;
  var user = getUsers().find(function (u) { return u.email === email && u.password === password; });

  if (!user) {
    message.textContent = 'Неверный e-mail или пароль';
    return;
  }
  localStorage.setItem(SESSION_KEY, JSON.stringify({ email: user.email }));
  message.className = 'success';
  message.textContent = 'Вход выполнен, ' + user.fio;
});
