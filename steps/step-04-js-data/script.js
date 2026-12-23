/* Шаг 04 · рендер дня из данных window.SCHEDULE. */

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
  var day = SCHEDULE.days[dayIndex];
  var app = document.getElementById('app');
  app.innerHTML = day ? dayHtml(day) : '<p class="empty">Пар нет</p>';
}

renderDay(0);
