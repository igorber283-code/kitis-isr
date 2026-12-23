/* Шаг 08 · бронирование аудитории. «База» — localStorage (учебный прототип). */
'use strict';

var KEYS = { users: 'kitis-de:users', session: 'kitis-de:session', bookings: 'kitis-de:bookings' };
var ROOMS = ['104', '105', '201', '403', '109м'];
var STATUS = { new: 'новая', approved: 'подтверждена', rejected: 'отклонена' };

var $ = function (id) { return document.getElementById(id); };

function load(key, fallback) {
  try { return JSON.parse(localStorage.getItem(key)) || fallback; } catch (e) { return fallback; }
}
function save(key, value) { localStorage.setItem(key, JSON.stringify(value)); }

function currentUser() {
  var session = load(KEYS.session, null);
  if (!session) return null;
  return load(KEYS.users, []).find(function (u) { return u.email === session.email; }) || null;
}

function today() {
  var d = new Date();
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

/* Текст вставляется только через textContent — разметка из заявок не выполняется. */
function el(tag, text, className) {
  var node = document.createElement(tag);
  if (text !== undefined) node.textContent = text;
  if (className) node.className = className;
  return node;
}

/* --- регистрация и вход --- */
$('phone').addEventListener('input', function () {
  var d = this.value.replace(/\D/g, '').replace(/^[78]/, '').slice(0, 10);
  var result = d.length ? '+7(' + d.slice(0, 3) : '';
  if (d.length > 3) result += ')-' + d.slice(3, 6);
  if (d.length > 6) result += '-' + d.slice(6, 8);
  if (d.length > 8) result += '-' + d.slice(8);
  this.value = result;
});

$('reg-form').addEventListener('submit', function (e) {
  e.preventDefault();
  var user = {
    fio: $('fio').value.trim().replace(/\s+/g, ' '),
    phone: $('phone').value,
    email: $('email').value.trim().toLowerCase(),
    password: $('password').value,
    role: 'student'
  };
  var users = load(KEYS.users, []);
  var error = '';
  if (!/^[А-ЯЁа-яё-]+( [А-ЯЁа-яё-]+){1,2}$/.test(user.fio)) error = 'ФИО: 2–3 слова кириллицей';
  else if (!/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/.test(user.phone)) error = 'Введи телефон целиком';
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(user.email)) error = 'Неверный формат e-mail';
  else if (users.some(function (u) { return u.email === user.email; })) error = 'Этот e-mail уже зарегистрирован';
  else if (!/^(?=.*[A-Za-zА-Яа-яЁё])(?=.*\d).{8,}$/.test(user.password)) error = 'Пароль: от 8 символов, буквы и цифры';
  else if ($('password2').value !== user.password) error = 'Пароли не совпадают';
  $('reg-error').textContent = error;
  if (error) return;
  users.push(user);
  save(KEYS.users, users);
  save(KEYS.session, { email: user.email });
  this.reset();
  render();
});

$('login-form').addEventListener('submit', function (e) {
  e.preventDefault();
  var email = $('login-email').value.trim().toLowerCase();
  var password = $('login-password').value;
  var user = load(KEYS.users, []).find(function (u) { return u.email === email && u.password === password; });
  $('login-error').textContent = user ? '' : 'Неверный e-mail или пароль';
  if (!user) return;
  save(KEYS.session, { email: user.email });
  this.reset();
  render();
});

$('logout').addEventListener('click', function () {
  localStorage.removeItem(KEYS.session);
  render();
});

/* --- заявки --- */
ROOMS.forEach(function (room) { $('room').append(new Option(room, room)); });
for (var i = 1; i <= 6; i++) $('pair').append(new Option(i, i));

$('booking-form').addEventListener('submit', function (e) {
  e.preventDefault();
  var user = currentUser();
  if (!user) return render();
  var booking = {
    id: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
    email: user.email, // ФИО берём из users по email, чтобы не дублировать
    room: $('room').value,
    date: $('date').value,
    pair: Number($('pair').value),
    purpose: $('purpose').value.trim(),
    status: 'new',
    reason: ''
  };
  var error = '';
  if (!booking.date || !booking.purpose || !booking.room || !booking.pair) error = 'Заполни все поля';
  else if (booking.date < today()) error = 'Дата не может быть в прошлом';
  $('booking-error').textContent = error;
  if (error) return;
  var all = load(KEYS.bookings, []);
  all.push(booking);
  save(KEYS.bookings, all);
  this.reset();
  render();
});

/* Меняем статус только у «новой»: из конечных статусов назад нельзя. */
function decide(id, status, reason) {
  var user = currentUser();
  if (!user || user.role !== 'admin') return;
  var all = load(KEYS.bookings, []);
  var booking = all.find(function (b) { return b.id === id; });
  $('admin-error').textContent = '';
  if (!booking || booking.status !== 'new') return render();
  if (status === 'rejected' && !reason) {
    $('admin-error').textContent = 'Укажи причину отказа';
    return;
  }
  if (status === 'approved') {
    var busy = all.some(function (b) {
      return b.status === 'approved' && b.room === booking.room && b.date === booking.date && b.pair === booking.pair;
    });
    if (busy) {
      var day = booking.date.slice(8) + '.' + booking.date.slice(5, 7);
      $('admin-error').textContent = booking.room + ' уже занята на ' + day + ', ' + booking.pair + ' пара';
      return;
    }
  }
  booking.status = status;
  booking.reason = status === 'rejected' ? reason : '';
  save(KEYS.bookings, all);
  render();
}

function bookingItem(booking, isAdmin) {
  var item = el('li', undefined, booking.status);
  item.append(el('div', 'Ауд. ' + booking.room + ' · ' + booking.date.split('-').reverse().join('.') + ' · ' + booking.pair + ' пара'));
  item.append(el('div', booking.purpose));
  if (isAdmin) {
    var author = load(KEYS.users, []).find(function (u) { return u.email === booking.email; });
    item.append(el('div', 'Автор: ' + (author ? author.fio : '—') + ', ' + booking.email));
  }
  item.append(el('span', STATUS[booking.status], 'badge'));
  if (booking.reason) item.append(el('div', 'Причина: ' + booking.reason));
  if (isAdmin && booking.status === 'new') {
    var actions = el('div', undefined, 'actions');
    var approve = el('button', 'Подтвердить');
    var reason = el('input');
    reason.placeholder = 'Причина отказа';
    var reject = el('button', 'Отклонить');
    approve.type = reject.type = 'button';
    approve.addEventListener('click', function () { decide(booking.id, 'approved', ''); });
    reject.addEventListener('click', function () { decide(booking.id, 'rejected', reason.value.trim()); });
    actions.append(approve, reason, reject);
    item.append(actions);
  }
  return item;
}

function render() {
  var user = currentUser();
  $('guest').hidden = Boolean(user);
  $('cabinet').hidden = !user;
  $('list').replaceChildren();
  $('admin-error').textContent = '';
  if (!user) return;
  var isAdmin = user.role === 'admin';
  $('who').textContent = user.fio + (isAdmin ? ' (админ)' : ' (студент)');
  $('booking-form').hidden = isAdmin;
  $('list-title').textContent = isAdmin ? 'Все заявки' : 'Мои заявки';
  $('date').min = today();
  var list = load(KEYS.bookings, []).filter(function (b) { return isAdmin || b.email === user.email; });
  if (!list.length) $('list').append(el('li', 'Заявок пока нет'));
  list.forEach(function (b) { $('list').append(bookingItem(b, isAdmin)); });
}

render();
