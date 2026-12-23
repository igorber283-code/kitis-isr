/* Шаг 05 · дни, избранное, таймер. */

var FAV_KEY = 'kitis-de:fav';
var GROUP = 'ИСр24-1';

function lessonCard(lesson) {
  var room = lesson.room === null ? 'Дистант' : 'ауд. ' + lesson.room;
  return '<div class="lesson-card" style="border-left-color:' + lesson.color + '">' +
    '<span class="lesson-num" style="color:' + lesson.color + '">' + lesson.badge + '</span>' +
    '<div><div class="lesson-subject">' + lesson.subject + '</div>' +
    '<div class="lesson-meta">' + lesson.start + '–' + lesson.end + ' · ' + lesson.teacher + ' · ' + room + '</div></div>' +
    '</div>';
}

function dayHtml(day) {
  var title = '<h2 class="day-title">' + day.weekday + '</h2>';
  if (!day.lessons.length) return title + '<p class="empty">Пар нет</p>';
  return title + day.lessons.map(lessonCard).join('');
}

function renderDay(dayIndex) {
  document.getElementById('app').innerHTML = dayHtml(SCHEDULE.days[dayIndex]);
}

/* --- время: ?now задаёт начальный момент, дальше часы идут --- */
var nowParam = new URLSearchParams(location.search).get('now');
var demoStart = nowParam ? new Date(nowParam).getTime() : NaN;
var offset = isNaN(demoStart) ? 0 : demoStart - Date.now();

function getNow() {
  return new Date(Date.now() + offset);
}

function dateKey(date) {
  var m = String(date.getMonth() + 1).padStart(2, '0');
  var d = String(date.getDate()).padStart(2, '0');
  return date.getFullYear() + '-' + m + '-' + d;
}

function todayIndex() {
  return SCHEDULE.days.findIndex(function (day) { return day.date === dateKey(getNow()); });
}

function atTime(date, hhmm) {
  var parts = hhmm.split(':');
  var result = new Date(date);
  result.setHours(Number(parts[0]), Number(parts[1]), 0, 0);
  return result;
}

/* --- дни --- */
var selected = 0;

function selectDay(i) {
  selected = i;
  document.querySelectorAll('.day-btn').forEach(function (btn) {
    btn.classList.toggle('active', Number(btn.dataset.day) === i);
  });
  renderDay(i);
  tick();
}

function tick() {
  var now = getNow();
  var today = todayIndex();
  var cards = document.querySelectorAll('#app .lesson-card');
  var timer = document.getElementById('timer');
  cards.forEach(function (card) { card.classList.remove('current'); });

  if (today < 0) {
    timer.textContent = 'Пар нет';
    return;
  }
  var lessons = SCHEDULE.days[today].lessons;
  for (var i = 0; i < lessons.length; i++) {
    var start = atTime(now, lessons[i].start);
    var end = atTime(now, lessons[i].end);
    if (now >= start && now < end) {
      if (selected === today) cards[i].classList.add('current');
      timer.textContent = 'До конца пары: ' + Math.ceil((end - now) / 60000) + ' мин';
      return;
    }
    if (now < start) {
      timer.textContent = 'Следующая пара в ' + lessons[i].start;
      return;
    }
  }
  timer.textContent = 'Пар нет';
}

/* --- избранное --- */
var favBtn = document.getElementById('fav-btn');

function showFavorite() {
  var saved = localStorage.getItem(FAV_KEY) === GROUP;
  favBtn.setAttribute('aria-pressed', String(saved));
  favBtn.textContent = saved ? '★ В избранном' : '☆ В избранное';
}

favBtn.addEventListener('click', function () {
  if (localStorage.getItem(FAV_KEY) === GROUP) localStorage.removeItem(FAV_KEY);
  else localStorage.setItem(FAV_KEY, GROUP);
  showFavorite();
});

document.querySelectorAll('.day-btn').forEach(function (btn) {
  btn.addEventListener('click', function () { selectDay(Number(btn.dataset.day)); });
});

showFavorite();
selectDay(offset && todayIndex() >= 0 ? todayIndex() : 0);
setInterval(tick, 1000);
