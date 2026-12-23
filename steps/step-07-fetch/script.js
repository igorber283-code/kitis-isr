/* Шаг 07 · fetch и состояния «грузится / ошибка / пусто». */

var DATA_URL = '../../data/schedule.json';
var lastUrl = DATA_URL;
var statusEl = document.getElementById('status');
var retryEl = document.getElementById('retry');
var appEl = document.getElementById('app');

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

async function loadSchedule(url) {
  lastUrl = url;
  statusEl.hidden = false;
  statusEl.textContent = 'Загрузка…';
  retryEl.hidden = true;
  appEl.innerHTML = '';
  try {
    var response = await fetch(url);
    if (!response.ok) throw new Error('HTTP ' + response.status); // fetch сам не считает 404 ошибкой
    var data = await response.json();
    var empty = !data.days.some(function (day) { return day.lessons.length; });
    if (empty) {
      statusEl.textContent = 'Пар нет';
      return;
    }
    appEl.innerHTML = dayHtml(data.days[0]);
    statusEl.textContent = 'Готово';
    statusEl.hidden = true;
  } catch (e) {
    statusEl.textContent = 'Не удалось загрузить расписание';
    retryEl.hidden = false;
  }
}

retryEl.addEventListener('click', function () { loadSchedule(lastUrl); });

loadSchedule(DATA_URL);
