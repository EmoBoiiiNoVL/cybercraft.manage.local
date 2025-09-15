document.addEventListener('DOMContentLoaded', function() {
    const confirmRoleChangeButtons = document.querySelectorAll('.confirm-role-change');

    confirmRoleChangeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.dataset.userId;
            const selectElement = this.previousElementSibling; // Получаем предыдущий элемент (select)
            const newRole = selectElement.value;

            fetch('edit/edit_user_role.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `user_id=${userId}&new_role=${newRole}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Роль пользователя успешно изменена!');
                    } else {
                        alert('Ошибка при изменении роли пользователя: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при отправке запроса.');
                });
        });
    });

    const showEmployeeDetailsLinks = document.querySelectorAll('.show-employee-details');
    const employeeDetailsModal = document.getElementById('employeeDetailsModal');
    const closeEmployeeDetailsModal = document.getElementById('closeEmployeeDetailsModal');
    const employeeDetails = document.getElementById('employeeDetails');

    showEmployeeDetailsLinks.forEach(link => {
        link.addEventListener('click', async function(event) {
            event.preventDefault();

            const userId = this.dataset.userId;

            // Получаем данные о сотруднике с сервера
            const employee = await getEmployeeDetails(userId);

            // Отображаем данные о сотруднике в модальном окне
            employeeDetails.innerHTML = `
                <p><strong>ФИО:</strong> ${employee.Surname} ${employee.Name} ${employee.MiddleName}</p>
                <p><strong>Телефон:</strong> ${employee.PhoneNumber}</p>
                <p><strong>Email:</strong> ${employee.EMail}</p>
            `;

            employeeDetailsModal.style.display = 'block';
        });
    });

    if (closeEmployeeDetailsModal) {
        closeEmployeeDetailsModal.addEventListener('click', function() {
            employeeDetailsModal.style.display = 'none';
        });
    }

    window.addEventListener('click', function(event) {
        if (event.target == employeeDetailsModal) {
            employeeDetailsModal.style.display = 'none';
        }
    });

    // Функция для получения данных о сотруднике с сервера
    async function getEmployeeDetails(userId) {
        const response = await fetch(`get/get_employee_details.php?user_id=${userId}`);
        const data = await response.json();
        return data;
    }
});