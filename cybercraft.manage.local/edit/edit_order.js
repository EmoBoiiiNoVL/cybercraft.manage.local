document.addEventListener('DOMContentLoaded', function() {
    const editOrderButtons = document.querySelectorAll('.edit-order-btn');
    const editOrderModal = document.getElementById('editOrderModal');
    const closeEditOrderModal = document.getElementById('closeEditOrderModal');

    const editClientSurnameInput = document.getElementById('editClientSurname');
    const editClientNameInput = document.getElementById('editClientName');
    const editPhoneNumberInput = document.getElementById('editPhoneNumber');
    const editEmailInput = document.getElementById('editEmail');
    const editProductNameInput = document.getElementById('editProductName');
    const editProductTypeSelect = document.getElementById('editProductType');
    const editQuantityInput = document.getElementById('editQuantity');
    const editTargetDateInput = document.getElementById('editTargetDate');

    const editProductIdInput = document.getElementById('editProductId');
    const editClientIdInput = document.getElementById('editClientId');
    const editOrderNumberInput = document.getElementById('editOrderNumber');

    editOrderButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const clientId = this.dataset.clientId;
            const orderNumber = this.dataset.orderNumber;

            const clientSurname = this.dataset.clientSurname; // Получаем из data-атрибута
            const clientName = this.dataset.clientName; // Получаем из data-атрибута
            const phoneNumber = this.dataset.phoneNumber; // Получаем из data-атрибута
            const email = this.dataset.email; // Получаем из data-атрибута
            const productName = this.dataset.productName;
            const productType = this.dataset.productType;
            const quantity = this.dataset.quantity;
            const targetDate = this.dataset.targetDate;
            // const orderStatus = this.dataset.orderStatus; // Убрали

            editClientSurnameInput.value = clientSurname; // Заполняем
            editClientNameInput.value = clientName; // Заполняем
            editPhoneNumberInput.value = phoneNumber; // Заполняем
            editEmailInput.value = email; // Заполняем
            editProductNameInput.value = productName;
            editProductTypeSelect.value = productType;
            editQuantityInput.value = quantity;
            editTargetDateInput.value = targetDate;
            // editOrderStatusSelect.value = orderStatus; // Убрали

            editProductIdInput.value = productId;
            editClientIdInput.value = clientId;
            editOrderNumberInput.value = orderNumber;

            editOrderModal.style.display = 'block';
        });
    });

    closeEditOrderModal.addEventListener('click', function() {
        editOrderModal.style.display = 'none';
    });

    window.addEventListener('click', function(event) {
        if (event.target == editOrderModal) {
            editOrderModal.style.display = 'none';
        }
    });

    const editOrderForm = document.getElementById('editOrderForm');

    editOrderForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const productId = document.getElementById('editProductId').value;
        const clientId = document.getElementById('editClientId').value;
        const orderNumber = document.getElementById('editOrderNumber').value;

        const clientSurname = document.getElementById('editClientSurname').value;
        const clientName = document.getElementById('editClientName').value;
        const phoneNumber = document.getElementById('editPhoneNumber').value;
        const email = document.getElementById('editEmail').value;
        const productName = document.getElementById('editProductName').value;
        const productType = document.getElementById('editProductType').value;
        const quantity = document.getElementById('editQuantity').value;
        const targetDate = document.getElementById('editTargetDate').value;
        // const orderStatus = document.getElementById('editOrderStatus').value; // Убрали

        fetch('edit/edit_order.php', { // Используем отдельный файл edit_order.php
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&client_id=${clientId}&order_number=${orderNumber}&client_surname=${clientSurname}&client_name=${clientName}&phone_number=${phoneNumber}&email=${email}&product_name=${productName}&product_type=${productType}&quantity=${quantity}&target_date=${targetDate}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Заказ успешно обновлен!');
                    editOrderModal.style.display = 'none';
                    location.reload();
                } else {
                    alert('Ошибка при обновлении заказа: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при отправке запроса.');
            });
    });

    const deleteOrderButtons = document.querySelectorAll('.delete-order-btn');

    deleteOrderButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const clientId = this.dataset.clientId;
            const orderNumber = this.dataset.orderNumber;

            if (confirm('Вы уверены, что хотите удалить этот заказ?')) {
                fetch('edit/delete_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}&client_id=${clientId}&order_number=${orderNumber}`
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            location.reload();
                        } else {
                            alert('Ошибка при удалении заказа: ' + data.error);
                        }
                    })
                    .catch(error => {
                        console.error('Ошибка:', error);
                        alert('Произошла ошибка при отправке запроса.');
                    });
            }
        });
    });
});