// Charts on the statistics page, drawn with Chart.js.
const COLORS = {
  red: "255, 99, 132",
  orange: "255, 159, 64",
  yellow: "255, 205, 86",
  green: "75, 192, 192",
  blue: "54, 162, 235",
  purple: "153, 102, 255",
  grey: "201, 203, 207",
};
const solid = (color) => `rgb(${color})`;
const pale = (color) => `rgba(${color}, 0.2)`;
const startAtZero = { scales: { y: { beginAtZero: true } } };

function drawPie(id, labels, data) {
  const colors = [COLORS.red, COLORS.blue, COLORS.yellow].map(solid);
  new Chart(document.getElementById(id), {
    type: "pie",
    data: { labels, datasets: [{ data, backgroundColor: colors, hoverOffset: 4 }] },
  });
}

function drawBars(id, labels, data, title) {
  const colors = Object.values(COLORS);
  new Chart(document.getElementById(id), {
    type: "bar",
    data: {
      labels,
      datasets: [{ label: title, data, backgroundColor: colors.map(pale), borderColor: colors.map(solid), borderWidth: 1 }],
    },
    options: startAtZero,
  });
}

function drawGrowth(id, labels, students, graduates) {
  const [blue, orange] = [COLORS.blue, COLORS.orange].map(solid);
  new Chart(document.getElementById(id), {
    data: {
      labels,
      datasets: [
        { type: "line", label: "Students in the fall", data: students, borderColor: blue, backgroundColor: blue },
        { type: "bar", label: "Graduates the next calendar year", data: graduates, backgroundColor: orange },
      ],
    },
    options: startAtZero,
  });
}
