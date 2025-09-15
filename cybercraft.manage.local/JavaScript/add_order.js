document.addEventListener('DOMContentLoaded', () => {
    const addOrderItemButton = document.getElementById('addOrderItem');
    const addOrderForm = document.getElementById('addOrderForm');
    const addOrderFormContainer = document.getElementById('addOrderFormContainer'); // Добавляем ссылку на контейнер

    addOrderItemButton.addEventListener('click', () => {
        const newItem = document.createElement('div');
        newItem.classList.add('order-item');
        newItem.innerHTML = `
            <label for="productID">Название продукта:</label>
            <select name="productID[]" required>
                <?php
                $sql_products = "SELECT ProductID, Name FROM product";
                $result_products = $conn->query($sql_products);
                while ($row = $result_products->fetch_assoc()): ?>
                    <option value="<?php echo $row['ProductID']; ?>"><?php echo $row['Name']; ?></option>
                <?php endwhile; ?>
            </select><br>

            <label for="clientName">Имя клиента:</label>
            <input type="text" name="clientName[]" required><br>

            <label for="clientSurname">Фамилия клиента:</label>
            <input type="text" name="clientSurname[]" required><br>

            <label for="clientPhoneNumber">Номер телефона клиента:</label>
            <input type="text" name="clientPhoneNumber[]" required><br>

            <label for="clientEmail">Email клиента:</label>
            <input type="email" name="clientEmail[]" required><br>

            <label for="quantity">Количество:</label>
            <input type="number" name="quantity[]" value="1" min="1" required><br>

            <label for="customFile">Файл (кастомизации):</label>
            <input type="file" name="customFile[]" accept=".obj, .stl, .fbx"><br>
        `;
        addOrderForm.appendChild(newItem);
    });

    addOrderForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(addOrderForm); //  Собираем данные формы

        try {
            const response = await fetch('add_order.php', { // Отправляем на add_order.php
                method: 'POST',
                body: formData
            });

            if (!response.ok) { // Проверяем HTTP статус
                throw new Error(`HTTP error! status: ${response.status}`);
            }


            const data = await response.json();  //  Разбираем JSON ответ

            if (data.success) {
                alert(data.success); // Выводим сообщение об успехе
                addOrderForm.reset(); // Очищаем форму
                addOrderFormContainer.innerHTML = ''; // Очищаем все dynamic product item's
                addOrderFormContainer.appendChild(addOrderForm); //  Возвращаем форму в контейнер


            } else if (data.error) {
                alert(data.error);  // Выводим сообщение об ошибке
            }

        } catch (error) {
            console.error('There was an error!', error);
            alert(`Произошла ошибка: ${error.message}`);
        }
    });

});