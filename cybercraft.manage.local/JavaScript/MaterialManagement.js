document.addEventListener('DOMContentLoaded', function() {
    const addMaterialBtn = document.getElementById('addMaterialBtn');
    const addMaterialModal = document.getElementById('addMaterialModal');
    const addMaterialForm = document.getElementById('addMaterialForm');
    const editMaterialModal = document.getElementById('editMaterialModal');
    const editMaterialForm = document.getElementById('editMaterialForm');
    const overlay = document.getElementById('overlay');

    // Функция для открытия модального окна
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('show');
        overlay.style.display = 'block';
    }

    // Функция для закрытия модального окна
    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
        overlay.style.display = 'none';

        // Сбрасываем форму, если она есть в модальном окне
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
        }
    }

    // Открытие модального окна добавления материала
    if (addMaterialBtn) {  // Проверка, что элемент существует
        addMaterialBtn.addEventListener('click', function() {
            openModal('addMaterialModal');
        });
    }

    // Отправка формы добавления материала
    if (addMaterialForm) { // Проверка, что элемент существует
        addMaterialForm.addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(addMaterialForm);

            fetch('add/add_material.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeModal('addMaterialModal');
                        location.reload();
                    } else {
                        alert('Ошибка: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при отправке данных.');
                });
        });
    }

    // Обработка кнопок "Редактировать"
    document.querySelectorAll('.editMaterialBtn').forEach(button => {
        button.addEventListener('click', function() {
            const materialId = this.dataset.materialId;
            openEditMaterialModal(materialId);
        });
    });

    // Функция для открытия модального окна редактирования и заполнения данных
    function openEditMaterialModal(materialId) {
        fetch(`get/get_material.php?id=${materialId}`)  // Создайте файл get_material.php
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('edit_material_id').value = data.material.id;
                    document.getElementById('edit_name').value = data.material.name;
                    document.getElementById('edit_unit').value = data.material.unit;
                    document.getElementById('edit_stock_quantity').value = data.material.stock_quantity;
                    // Заполняем поле даты поступления
                    document.getElementById('edit_receipt_date').value = data.material.receipt_date;
                    openModal('editMaterialModal');
                } else {
                    alert('Ошибка: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при получении данных материала.');
            });
    }

    // Отправка формы редактирования материала
    if (editMaterialForm) { // Проверка, что элемент существует
        editMaterialForm.addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(editMaterialForm);

            fetch('edit/edit_material.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeModal('editMaterialModal');
                        location.reload();
                    } else {
                        alert('Ошибка: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при отправке данных.');
                });
        });
    }

    // Обработка кнопок "Удалить"
    document.querySelectorAll('.deleteMaterialBtn').forEach(button => {
        button.addEventListener('click', function() {
            const materialId = this.dataset.materialId;
            if (confirm('Вы уверены, что хотите удалить этот материал?')) {
                deleteMaterial(materialId);
            }
        });
    });

    // Функция для удаления материала
    function deleteMaterial(materialId) {
        fetch('edit/delete_material.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `id=${materialId}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при удалении материала.');
            });
    }

    // Находим все элементы с классом 'close-modal' и добавляем обработчик клика
    const closeModalButtons = document.querySelectorAll('.close-modal');
    closeModalButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Определяем, к какому модальному окну принадлежит кнопка
            const modal = this.closest('.modal'); // Находим ближайший родительский элемент с классом 'modal'
            if (modal) {
                closeModal(modal.id); // Используем универсальную функцию closeModal
            }
        });
    });
});