document.addEventListener('DOMContentLoaded', function() {
    const editProductButtons = document.querySelectorAll('.edit-product-btn');
    const editProductModal = document.getElementById('editProductModal');
    const closeEditProductModal = document.getElementById('closeEditProductModal');
    const editProductNameInput = document.getElementById('editProductName');
    const editProductTypeInput = document.getElementById('editProductType');
    const editFranchiseInput = document.getElementById('editFranchise');
    const editDescriptionTextarea = document.getElementById('editDescription');
    const editProductIdInput = document.getElementById('editProductId');
    const editMaterialsTableBody = document.getElementById('editMaterialsTable').getElementsByTagName('tbody')[0];

    editProductButtons.forEach(button => {
        button.addEventListener('click', async function() { // Добавляем async
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            const productType = this.dataset.productType;
            const franchise = this.dataset.franchise;
            const description = this.dataset.description;

            editProductNameInput.value = productName;
            editProductTypeInput.value = productType;
            editFranchiseInput.value = franchise;
            editDescriptionTextarea.value = description;
            editProductIdInput.value = productId;

            // Очищаем таблицу перед заполнением
            editMaterialsTableBody.innerHTML = '';

            // Получаем данные о материалах для продукта с сервера
            const materials = await getProductMaterials(productId);

            // Заполняем таблицу материалами
            materials.forEach(material => {
                const newRow = createMaterialRow(material.id, material.name, material.consumption_rate);
                editMaterialsTableBody.appendChild(newRow);
            });

            editProductModal.style.display = 'block';
        });
    });

    closeEditProductModal.addEventListener('click', function() {
        editProductModal.style.display = 'none';
    });

    window.addEventListener('click', function(event) {
        if (event.target == editProductModal) {
            editProductModal.style.display = 'none';
        }
    });

    // Функция для получения данных о материалах для продукта с сервера
    async function getProductMaterials(productId) {
        const response = await fetch(`get/get_product_materials.php?product_id=${productId}`);
        const data = await response.json();
        return data;
    }

    // Функция для создания строки таблицы материалов
    function createMaterialRow(materialId, materialName, consumptionRate) {
        const newRow = document.createElement('tr');
        newRow.innerHTML = `
            <td>
                <select name="material_id[]">
                    <option value="${materialId}" selected>${materialName}</option>
                </select>
            </td>
            <td><input type="number" name="consumption_rate[]" step="0.0001" value="${consumptionRate}"></td>
            <td><button type="button" onclick="removeMaterialRow(this)">Удалить</button></td>
        `;
        return newRow;
    }

    const editProductForm = document.getElementById('editProductForm');

    editProductForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const productId = document.getElementById('editProductId').value;
        const productName = document.getElementById('editProductName').value;
        const productType = document.getElementById('editProductType').value;
        const franchise = document.getElementById('editFranchise').value;
        const description = document.getElementById('editDescription').value;

        // Получаем данные о материалах из таблицы
        const materialIds = Array.from(document.querySelectorAll('#editMaterialsTable tbody select[name="material_id[]"]')).map(select => select.value);
        const consumptionRates = Array.from(document.querySelectorAll('#editMaterialsTable tbody input[name="consumption_rate[]"]')).map(input => input.value);

        // Преобразуем данные о материалах в JSON-строку
        const materialsData = JSON.stringify(materialIds.map((materialId, index) => ({
            material_id: materialId,
            consumption_rate: consumptionRates[index]
        })));

        fetch('edit/edit_product.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&product_name=${productName}&product_type=${productType}&franchise=${franchise}&description=${description}&materials=${materialsData}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Продукт успешно обновлен!');
                    editProductModal.style.display = 'none';
                    location.reload();
                } else {
                    alert('Ошибка при обновлении продукта: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при отправке запроса.');
            });
    });
});