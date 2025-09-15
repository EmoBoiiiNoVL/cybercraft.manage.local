document.addEventListener('DOMContentLoaded', () => {
    const profileButton = document.querySelector('#profileButton');
    const profilePanel = document.getElementById('profilePanel');
    const closeButton = document.getElementById('closeButton');
    const profileInfo = document.getElementById('profileInfo');

    const changePasswordButton = document.getElementById('changePasswordButton');
    const changePasswordModal = document.getElementById('changePasswordModal');
    const closeChangePasswordModal = document.getElementById('closeChangePasswordModal');
    const modalChangePasswordForm = document.getElementById('modalChangePasswordForm');

    const deleteProfileButton = document.getElementById('deleteProfile');

    const overlay = document.getElementById('overlay');

    profileButton.addEventListener('click', () => {
        profilePanel.classList.add('open'); // Открываем панель профиля
        overlay.classList.add('active');  // Показываем и активируем оверлей
        profileInfo.innerHTML = `
        <p>ФИО: ${userData.Surname} ${userData.Name} ${userData.MiddleName}</p>
        <p>Телефон: ${userData.PhoneNumber}</p>
        <p>Email: ${userData.EMail}</p>
        <p>Роль: ${userData.role}</p>
            `;
    });

    closeButton.addEventListener('click', () => {
        profilePanel.classList.remove('open'); // Закрываем панель профиля
        overlay.classList.remove('active'); // Скрываем и деактивируем оверлей
    });

    changePasswordButton.addEventListener('click', () => {
        changePasswordModal.classList.add('show');
        // Не добавляем overlay здесь, так как он уже активен
    });

    closeChangePasswordModal.addEventListener('click', () => {
        changePasswordModal.classList.remove('show');
    });

    /*window.closeChangePasswordModal = function() {
        changePasswordModal.style.display = 'none';
    };*/

    /*closeModal.addEventListener('click', () => {
        changePasswordModal.classList.remove('show');
        // Не скрываем overlay здесь, так как он должен оставаться активным, пока открыта панель профиля
    });*/

    modalChangePasswordForm.addEventListener('submit', (event) => {
        event.preventDefault();
        changePassword();
    });



    async function changePassword() {
        const newPassword = document.getElementById('modalNewPassword').value;
        const confirmPassword = document.getElementById('modalConfirmPassword').value;

        if (newPassword !== confirmPassword) {
            alert("Пароли не совпадают.");
            return;
        }

        try {
            const response = await fetch('profile_action/change_password.php', {
                method: 'POST',
                body: new URLSearchParams({ newPassword: newPassword })
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.error || "Ошибка при изменении пароля.");
            }


            alert("Пароль успешно изменен.");
            changePasswordModal.classList.remove('show');
            modalChangePasswordForm.reset();

        } catch (error) {
            console.error('Ошибка:', error);
            alert(error.message);
        }
    }

    deleteProfileButton.addEventListener('click', () => {
        if (confirm("Вы уверены, что хотите удалить свой профиль?")) {
            deleteProfile();
        }
    });


    async function deleteProfile() {
        try {
            const response = await fetch('profile_action/delete_profile.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'delete_profile'})
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.error || "Ошибка при удалении профиля.");
            }

            window.location.href = 'index.php';

        } catch (error) {
            console.error("Ошибка при удалении профиля:", error);
            alert(error.message);
        }
    }

    if (profileButton) {
        profileButton.addEventListener('click', function(event) {
            event.preventDefault();
            profilePanel.style.display = 'block';
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', function() {
            profilePanel.style.display = 'none';
        });
    }

    window.addEventListener('click', function(event) {
        if (event.target == profilePanel) {
            profilePanel.style.display = 'none';
        }
    });
});