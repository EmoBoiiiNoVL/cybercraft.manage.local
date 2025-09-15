document.addEventListener('DOMContentLoaded', () => {
    let currentYear = new Date().getFullYear();
    let currentMonth = new Date().getMonth();

    function generateCalendar(year, month) {
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const numDays = lastDay.getDate();

        const monthNames = [
            "Январь", "Февраль", "Март", "Апрель", "Май", "Июнь",
            "Июль", "Август", "Сентябрь", "Октябрь", "Ноябрь", "Декабрь"
        ];

        const daysOfWeek = ["Пн", "Вт", "Ср", "Чт", "Пт", "Сб", "Вс"];

        let calendarHTML = `
            <div class="calendar">
                <div class="calendar-header">
                    <button onclick="previousMonth()"><</button>
                    <h3>${monthNames[month]} ${year}</h3>
                    <button onclick="nextMonth()">></button>
                </div>
                <table>
                    <thead>
                        <tr>
        `;

        for (let i = 0; i < 7; i++) {
            calendarHTML += `<th>${daysOfWeek[i]}</th>`;
        }

        calendarHTML += `
                        </tr>
                    </thead>
                    <tbody>
        `;

        let day = 1;
        let currentWeek = "<tr>";

// Правильный расчет пустых ячеек
        let firstDayWeekday = firstDay.getDay() === 0 ? 7 : firstDay.getDay(); // Воскресенье считаем 7-м днем
        for (let i = 1; i < firstDayWeekday; i++) {
            currentWeek += "<td></td>";
        }


        while (day <= numDays) {
            let currentDateClass = "";
            if (day === new Date().getDate() && month === new Date().getMonth() && year === new Date().getFullYear()) {
                currentDateClass = "current-date";
            }
            currentWeek += `<td class="${currentDateClass}">${day}</td>`;
            day++;


            if (new Date(year, month, day).getDay() === 1) {  // Переходим на новую строку, если следующий день - понедельник
                currentWeek += "</tr><tr>";
            }
        }

        currentWeek += "</tr>"; // Закрываем последнюю строку
        calendarHTML += currentWeek;


        calendarHTML += `
                    </tbody>
                </table>
            </div>
        `;

        document.querySelector('.calendar-container').innerHTML = calendarHTML;

        const prevButton = document.querySelector('.calendar-header button:first-of-type');
        const nextButton = document.querySelector('.calendar-header button:last-of-type');

        prevButton.addEventListener('click', previousMonth);
        nextButton.addEventListener('click', nextMonth);
    }

    function previousMonth() {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        generateCalendar(currentYear, currentMonth);
    }

    function nextMonth() {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        generateCalendar(currentYear, currentMonth);
    }

    generateCalendar(currentYear, currentMonth);
});