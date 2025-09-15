document.addEventListener('DOMContentLoaded', () => {
    console.log("order_management.js: DOMContentLoaded");

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        console.log("openModal вызвана с ID:", modalId);
        modal.classList.add('show');
    }

    const ordersTable = document.querySelector('.orders-table');
    const defectModal = document.getElementById('defectModal');
    const closeDefectModal = document.getElementById('closeDefectModal');
    const defectForm = document.getElementById('defectForm');

    // Функция для прикрепления обработчика к форме materialsForm (перемещена внутрь обработчика клика)
    function attachMaterialsFormHandler() {
        console.log("order_management.js: attachMaterialsFormHandler");
        const materialsForm = document.getElementById('materialsForm');
        const closeMaterialsModal = document.getElementById('closeMaterialsModal');

        console.log("order_management.js: materialsForm:", materialsForm);

        if (materialsForm) {
            materialsForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                const productId = document.getElementById('materialsProductId').value;
                const materialsModal = document.getElementById('materialsModal');
                const clientId = document.getElementById('materialsModal').dataset.clientId;
                const stageId = document.getElementById('materialsModal').dataset.stageId;

                console.log("productId в js:", productId);
                console.log("clientId в js:", clientId);
                console.log("stageId в js:", stageId);

                const formData = new FormData(materialsForm);
                formData.append('productId', productId);
                formData.append('clientId', clientId); // !!! Проверяем, что это добавлено
                formData.append('stage_id', stageId);

                try {
                    const response = await fetch('add/process_materials.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        alert(data.message || 'Материалы списаны и этап завершен!');
                        document.getElementById('materialsModal').classList.remove('show');
                        updateOrderTable();
                    } else {
                        alert('Ошибка: ' + data.error);
                    }
                } catch (error) {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при отправке данных.');
                }
            });

            closeMaterialsModal.addEventListener('click', () => {
                document.getElementById('materialsModal').classList.remove('show');
                console.log("order_management.js: closeMaterialsModal click");
            });
        } else {
            console.warn("order_management.js: materialsForm not found");
        }
    }

    // Функция для обновления таблицы заказов (заглушка, нужно реализовать)
    function updateOrderTable() {
        console.log("order_management.js: Обновление таблицы заказов...");
        //Здесь должен быть код, который обновляет таблицу заказов
        window.location.reload();
    }

    ordersTable.addEventListener('click', async (event) => {
        console.log("order_management.js: ordersTable click START");
        if (event.target.classList.contains('start-stage-btn') ||
            event.target.classList.contains('finish-stage-btn')) {

            console.log("order_management.js: Клик по кнопке 'Закончить этап'");

            const button = event.target;
            const productId = button.dataset.productId;
            const clientId = button.dataset.clientId;
            const stageId = button.dataset.stageId;

            const materialsModal = document.getElementById('materialsModal');
            materialsModal.dataset.clientId = clientId;
            materialsModal.dataset.stageId = stageId;

            console.log("order_management.js: ordersTable click: productId:", productId, "clientId:", clientId, "stageId:", stageId);

            let action = '';
            if (button.classList.contains('start-stage-btn')) {
                action = 'start_stage';
            } else if (button.classList.contains('finish-stage-btn')) {
                action = 'finish_stage';
            }

            console.log("order_management.js: ordersTable click: action:", action);

            if (action === 'finish_stage') {
                console.log("order_management.js: action === 'finish_stage'");

                console.log("productID в js:", productId);

                try {
                    // AJAX-запрос для получения материалов
                    const materialsResponse = await fetch(`get/get_product_materials.php?product_id=${productId}`);
                    const materials = await materialsResponse.json();

                    console.log("Материалы, полученные из базы данных:", materials); // Добавляем логирование
                    // Очищаем список материалов
                    const materialsList = document.getElementById('materialsList');
                    materialsList.innerHTML = '';

                    // Добавляем материалы в список
                    materials.forEach(material => {
                        console.log("Обрабатываемый материал:", material); // Добавляем логирование
                        const div = document.createElement('div');
                        div.className = 'form-group';
                        div.innerHTML = `
                        <label>
                            <input type="checkbox" name="materials[]" value="${material.id}" data-consumption-rate="${material.consumption_rate}">
                            ${material.name} (Расход: ${material.consumption_rate})
                        </label>
                    `;
                        materialsList.appendChild(div);
                    });

                    // Заполняем скрытые поля модального окна (ПЕРЕД ОТКРЫТИЕМ)
                    const materialsModal = document.getElementById('materialsModal');
                    document.getElementById('materialsProductId').value = productId;
                    materialsModal.dataset.stageId = stageId; // Добавляем stageId в data-атрибут

                    // Открываем модальное окно
                    materialsModal.classList.add('show');
                    console.log("order_management.js: ordersTable click: materialsModal opened");

                    // Привязываем обработчик к форме (после открытия модального окна)
                    attachMaterialsFormHandler();

                    console.log("order_management.js: ordersTable click END");
                    return; // Прекращаем дальнейшее выполнение функции
                } catch (error) {
                    console.error('Ошибка при загрузке материалов:', error);
                    alert('Ошибка при загрузке материалов.');
                    return;
                }
            }

            const params = new URLSearchParams();
            params.append('action', action);
            params.append('product_id', productId);
            params.append('client_id', clientId);
            params.append('stage_id', stageId);

            console.log("order_management.js: ordersTable click: data:", params.toString());

            try {
                const response = await fetch('OrderManagement.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: params
                });

                const data = await response.json();
                console.log("order_management.js: ordersTable click: response data:", data);

                if (data.success) {
                    alert(data.message || 'Действие выполнено успешно!');
                } else {
                    alert('Ошибка: ' + data.error);
                }

                // Обновляем таблицу заказов
                updateOrderTable();
            } catch (error) {
                console.error('order_management.js: ordersTable click: Ошибка:', error);
                alert('Произошла ошибка при отправке данных.');
            }
        } else if (event.target.classList.contains('defect-btn')) {
            const button = event.target;
            const productId = button.dataset.productId;
            const clientId = button.dataset.clientId;
            const currentStageId = button.dataset.currentStageId;

            // Заполняем скрытые поля формы
            document.getElementById('defectProductId').value = productId;
            document.getElementById('defectClientId').value = clientId;
            document.getElementById('defectCurrentStageId').value = currentStageId;

            // Открываем модальное окно
            defectModal.classList.add('show');
        }
    });


    closeDefectModal.addEventListener('click', () => {
        defectModal.classList.remove('show');
    });

    defectForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const productId = document.getElementById('defectProductId').value;
        const clientId = document.getElementById('defectClientId').value;
        const currentStageId = document.getElementById('defectCurrentStageId').value;
        const defectDescription = document.getElementById('defectDescription').value;

        const params = new URLSearchParams();
        params.append('action', 'register_defect');
        params.append('product_id', productId);
        params.append('client_id', clientId);
        params.append('current_stage_id', currentStageId);
        params.append('defect_description', defectDescription);

        try {
            const response = await fetch('OrderManagement.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: params
            });

            const data = await response.json();
            if (data.success) {
                alert(data.message || 'Дефект успешно зарегистрирован!');
                defectModal.classList.remove('show'); // Закрываем модальное окно
                // Обновляем таблицу заказов
                updateOrderTable();
            } else {
                alert('Ошибка: ' + data.error);
            }
        } catch (error) {
            console.error('Ошибка:', error);
            alert('Произошла ошибка при отправке данных.');
        }
    });

    function getTableHeaderName(columnName) {
        switch (columnName) {
            case "ClientSurname":
                return "Имя клиента";
            case "ProductName":
                return "Название продукта";
            case "OrderDate":
                return "Дата заказа";
            case "TargetDate":
                return "Плановая дата выполнения";
            default:
                return "";
        }
    }

    function getColumnIndex(columnName) {
        const table = document.querySelector(".orders-table");
        const headers = table.querySelectorAll("th");
        for (let i = 0; i < headers.length; i++) {
            if (headers[i].textContent === getTableHeaderName(columnName)) {
                return i;
            }
        }
        return -1; // Column not found
    }

    function sortTable(column) {
        let table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;

        table = document.querySelector(".orders-table");
        switching = true;
        dir = "asc";

        while (switching) {
            switching = false;
            rows = table.rows;

            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("TD")[getColumnIndex(column)];
                y = rows[i + 1].getElementsByTagName("TD")[getColumnIndex(column)];

                // Извлекаем фамилию (первое слово)
                let xValue = x.textContent.toLowerCase();
                let yValue = y.textContent.toLowerCase();
                if (dir == "asc") {
                    if (xValue > yValue) {
                        shouldSwitch = true;
                        break;
                    }
                } else if (dir == "desc") {
                    if (xValue < yValue) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount++;
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }

        localStorage.setItem('sortColumn', column);
        localStorage.setItem('sortDirection', dir);
    }
    const sortButtonClient = document.getElementById('sortButtonClient');
    const sortButtonProduct = document.getElementById('sortButtonProduct');
    const sortButtonDate = document.getElementById('sortButtonDate');
    const sortButtonTargetDate = document.getElementById('sortButtonTargetDate');
    const sortButtonOrderNumber = document.getElementById('sortButtonOrderNumber');

    sortButtonClient.addEventListener('click', () => sortTable('ClientSurname'));
    sortButtonProduct.addEventListener('click', () => sortTable('ProductName'));
    sortButtonDate.addEventListener('click', () => sortTable('OrderDate'));
    sortButtonTargetDate.addEventListener('click', () => sortTable('TargetDate'));
    sortButtonOrderNumber.addEventListener('click', () => sortTable('OrderNumber'));

    // Восстанавливаем состояние сортировки при загрузке страницы
    const savedColumn = localStorage.getItem('sortColumn');
    const savedDirection = localStorage.getItem('sortDirection');

    if (savedColumn) {
        sortTable(savedColumn, savedDirection);
        // Подсветить кнопку сортировки, если необходимо (добавьте CSS-классы)
        if (savedColumn === 'ClientSurname') {
            sortButtonClient.classList.add('active-sort');
        } else if (savedColumn === 'ProductName') {
            sortButtonProduct.classList.add('active-sort');
        } else if (savedColumn === 'OrderDate') {
            sortButtonDate.classList.add('active-sort');
        }
    }

    // Код для добавления нового заказа
    const addOrderBtn = document.getElementById('addOrderBtn');
    const addOrderModal = document.getElementById('addOrderModal');
    const closeModalAddOrder = document.getElementById('closeOrderModal');
    const addOrderForm = document.getElementById('addOrderForm');

    addOrderBtn.addEventListener('click', () => {
        openModal('addOrderModal');
    });

    closeModalAddOrder.addEventListener('click', () => {
        addOrderModal.classList.remove('show');
    });

    /*window.closeModalAddOrder = function() {
        addOrderModal.style.display = 'none';
    };*/

    function clearForm() {
        document.getElementById('clientSurname').value = '';
        document.getElementById('clientName').value = '';
        document.getElementById('PhoneNumber').value = '';
        document.getElementById('Email').value = '';
        document.getElementById('targetDate').value = '';
        document.getElementById('productName').value = '';
        document.getElementById('quantity').value = '1';
        document.getElementById('file').value = '';
        console.log('Очистка формы: ВСЕ поля');
    }

    async function processAddOrder() {
        const formData = new FormData(addOrderForm);
        try{
            const response = await fetch('add/add_order.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            if (data.success) {
                alert('Заказ добавлен!');
                clearForm();
                closeModalAddOrder.addEventListener('click', () => {
                    addOrderModal.classList.remove('show');
                });
                updateOrderTable();
            } else {
                alert('Ошибка при добавлении заказа: ' + data.error);
            }
        } catch (error){
            console.error('Ошибка:', error);
            alert('Произошла ошибка при отправке данных.');
        }
    }

    addOrderForm.addEventListener('submit', (event) => {
        event.preventDefault();
        processAddOrder();
    });

    const historyModal = document.getElementById('orderHistoryModal');
    let modalContentHistory = historyModal.querySelector('.modal-content')

    const historyLinks = document.querySelectorAll('.show-history-link');
    historyLinks.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const productID = link.dataset.productId;
            const clientID = link.dataset.clientId;
            console.log('Клик по истории: productID = ' + productID + ', clientID = ' + clientID);
            showOrderHistory(productID, clientID);
        });
    });


    async function showOrderHistory(productID, clientID) {
        try{
            const response = await fetch(`get/get_order_history.php?product_id=${encodeURIComponent(productID)}&client_id=${encodeURIComponent(clientID)}`);

            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            const history = await response.json();

            let tableHTML = `
                <h2>История изменений</h2>
                <span class="close-modal" id="closeOrderHistoryModal">×</span>
                <table>
                    <thead>
                        <tr>
                            <th>Этап производства</th>
                            <th>Дата изменения</th>
                            <th>Описание дефекта</th>
                        </tr>
                    </thead>
                    <tbody>`;

            history.forEach(item => {
                tableHTML += `
                        <tr>
                            <td>${item.StageName}</td>
                            <td>${item.ChangeDate}</td>
                            <td>${item.DefectNote || '-'}</td>
                        </tr>`;
            });

            tableHTML += `
                    </tbody>
                </table>`;

            modalContentHistory.innerHTML = tableHTML;
            openModal('orderHistoryModal');

            // Назначаем обработчик события для кнопки закрытия
            const closeOrderHistoryModal = document.getElementById('closeOrderHistoryModal');
            closeOrderHistoryModal.addEventListener('click', () => {
                document.getElementById('orderHistoryModal').classList.remove('show');
            });
        } catch (error){
            modalContentHistory.innerHTML = "<p>Произошла ошибка при загрузке истории изменений.</p>";
            console.error("Ошибка:", error);
            openModal('orderHistoryModal');
        }
    }

    document.querySelector('.dashboard-container').addEventListener('click', (event) => {
        if (event.target.id === 'closeOrderHistoryModal') {
            historyModal.classList.remove('show');
        }
    });

    const clientDetailsModal = document.getElementById('clientDetailsModal');
    let modalContentClient = clientDetailsModal.querySelector('.modal-content'); // <- Переместите эту строку сюда

    const clientDetailsLinks = document.querySelectorAll('.show-client-details');
    clientDetailsLinks.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const clientID = link.dataset.clientId;
            showClientDetails(clientID);
        });
    });

    async function showClientDetails(clientID) {
        try{
            const response = await fetch(`get/get_client_details.php?client_id=${clientID}`);
            const client = await response.json();

            const html = `
                    <h2>Информация о клиенте</h2>
                    <span class="close-modal" id="closeClientDetailsModal">×</span>
                    <p> ${client.ClientSurname} ${client.ClientName}</p>
                    <p>Телефон: ${client.PhoneNumber}</p>
                    <p>Email: ${client.Email}</p>
                `;

            modalContentClient.innerHTML = html; // Теперь это должно работать
            openModal('clientDetailsModal');

            // Назначаем обработчик событий для кнопки закрытия
            const closeClientDetailsModal = document.getElementById('closeClientDetailsModal');
            closeClientDetailsModal.addEventListener('click', () => {
                document.getElementById('clientDetailsModal').classList.remove('show');
            });
        } catch(error){
            modalContentClient.innerHTML = "<p>Произошла ошибка при загрузке данных клиента.</p>"; // И здесь тоже
            console.error("Ошибка:", error);
            openModal('clientDetailsModal'); // Открываем, даже если ошибка
        }
    }

    async function handleStageUpdate(productId, clientId, stageId, isDefect = false, defectDescription = '') {
        let url = '';
        let body = '';
        let alertMessage = '';

        if (isDefect) {
            url = 'update/register_defect.php';
            body = `product_id=${productId}&client_id=${clientId}¤t_stage_id=${currentStageId}&defect_description=${encodeURIComponent(defectDescription)}`;
            alertMessage = 'Дефект успешно зарегистрирован!';
        } else {
            url = 'update/finish_stage.php';
            body = `product_id=${productId}&client_id=${clientId}&stage_id=${stageId}`;
            alertMessage = 'Этап успешно завершен!';
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: body
            });

            console.log("Ответ от сервера:", response); // Добавляем логирование

            if (!response.ok) {
                console.error('Ошибка HTTP:', response.status, response.statusText);
                alert('Ошибка при выполнении запроса: ' + response.statusText);
                return; // Прерываем выполнение, если ошибка
            }

            const data = await response.json();

            if (data.success) {
                alert(alertMessage);
            } else {
                alert('Ошибка: ' + data.error);
            }
        } catch (error) {
            console.error('Ошибка:', error);
            alert('Произошла ошибка при отправке данных.');
        }
    }

    function openDefectModal(productId, clientId, currentStageId) {
        document.getElementById('defectProductId').value = productId;
        document.getElementById('defectClientId').value = clientId;
        document.getElementById('defectCurrentStageId').value = currentStageId;
        openModal('defectModal'); // Используйте вашу существующую функцию openModal
    }

    closeDefectModal.addEventListener('click', () => {
        defectModal.classList.remove('show');
    });

    async function startStage(productId, clientId, stageId) {
        console.log("startStage вызвана с параметрами:", productId, clientId, stageId); // Добавляем логирование

        try{
            const response = await fetch('update/start_stage.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `product_id=${productId}&client_id=${clientId}&stage_id=${stageId}`
            });

            console.log("Ответ от сервера (startStage):", response); // Добавляем логирование
            const data = await response.json();

            if (data.success) {
                alert('Этап успешно начат!');
                const savedColumn = localStorage.getItem('sortColumn');
                const savedDirection = localStorage.getItem('sortDirection');

            } else {
                alert('Ошибка при начале этапа: ' + data.error);
            }
        } catch (error){
            console.error('Ошибка:', error);
            alert('Произошла ошибка при отправке данных.');
        }
    }

    async function finishStage(productId, clientId, stageId) {
        console.log("finishStage вызвана с параметрами:", productId, clientId, stageId);

        try{
            const response = await fetch('update/finish_stage.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `product_id=${productId}&client_id=${clientId}&stage_id=${stageId}`
            });

            console.log("Ответ от сервера (finishStage):", response); // Добавляем логирование
            const data = await response.json();

            if (data.success) {
                alert('Этап успешно завершен!');
                const savedColumn = localStorage.getItem('sortColumn');
                const savedDirection = localStorage.getItem('sortDirection');

            } else {
                alert('Ошибка при завершении этапа: ' + data.error);
            }
        } catch (error){
            console.error('Ошибка:', error);
            alert('Произошла ошибка при отправке данных.');
        }
    }
    console.log("order_management.js: DOMContentLoaded END");
});