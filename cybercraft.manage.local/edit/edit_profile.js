document.addEventListener('DOMContentLoaded', function() {
    const profileButton = document.getElementById('profileButton');
    const profilePanel = document.getElementById('profilePanel');
    const closeButton = document.getElementById('closeButton');
    const editProfileButton = document.getElementById('editProfileButton');
    const editProfileModal = document.getElementById('editProfileModal');
    const closeEditProfileModal = document.getElementById('closeEditProfileModal');

    const editNameInput = document.getElementById('editName');
    const editSurnameInput = document.getElementById('editSurname');
    const editMiddleNameInput = document.getElementById('editMiddleName');
    const editPhoneNumberInput = document.getElementById('editPhoneNumber');
    const editEmailInput = document.getElementById('editEmail');

    if (editProfileButton) {
        editProfileButton.addEventListener('click', function(event) {
            event.preventDefault();

            // Заполняем форму данными пользователя
            editNameInput.value = userData.Name;
            editSurnameInput.value = userData.Surname;
            editMiddleNameInput.value = userData.MiddleName || ''; // Отчество может быть null
            editPhoneNumberInput.value = userData.PhoneNumber;
            editEmailInput.value = userData.EMail;

            editProfileModal.style.display = 'block';
        });
    }

    if (closeEditProfileModal) {
        closeEditProfileModal.addEventListener('click', function() {
            editProfileModal.style.display = 'none';
        });
    }

    window.addEventListener('click', function(event) {
        if (event.target == editProfileModal) {
            editProfileModal.style.display = 'none';
        }
    });

    const editProfileForm = document.getElementById('editProfileForm');

    if (editProfileForm) {
        editProfileForm.addEventListener('submit', function(event) {
            event.preventDefault();

            const name = editNameInput.value;
            const surname = editSurnameInput.value;
            const middleName = editMiddleNameInput.value;
            const phoneNumber = editPhoneNumberInput.value;
            const email = editEmailInput.value;

            fetch('edit/edit_profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `name=${name}&surname=${surname}&middleName=${middleName}&phoneNumber=${phoneNumber}&email=${email}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Профиль успешно обновлен!');
                        editProfileModal.style.display = 'none';
                        profilePanel.style.display = 'none';

                        // Обновляем отображение имени пользователя в шапке сайта
                        const userNameElement = document.querySelector('.user-info p');
                        if (userNameElement) {
                            userNameElement.innerHTML = `Здравствуйте, ${name}! <a href="#" id="profileButton">Профиль</a> | <a href="index.php">Выйти</a>`;
                        }

                        //  Обновляем userData, чтобы сохранить актуальные данные
                        userData.Name = name;
                        userData.Surname = surname;
                        userData.MiddleName = middleName;
                        userData.PhoneNumber = phoneNumber;
                        userData.EMail = email;
                        // Обновляем отображение ФИО в профиле
                        document.querySelector('#profileInfo p:first-child').textContent = `ФИО: ${surname} ${name} ${middleName}`;

                    } else {
                        alert('Ошибка при обновлении профиля: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при отправке запроса.');
                });
        });
    }
});