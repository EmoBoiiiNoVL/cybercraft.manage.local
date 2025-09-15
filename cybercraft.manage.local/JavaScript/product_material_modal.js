// Функция для добавления строки в таблицу материалов
function addMaterialRow() {
    const table = document.getElementById('editMaterialsTable').getElementsByTagName('tbody')[0];
    const existingRow = table.rows[0]; // Берем первую строку
    const newRow = existingRow.cloneNode(true); // Клонируем ее

    // Очищаем значения в новой строке
    const select = newRow.querySelector('select');
    const input = newRow.querySelector('input[type="number"]');
    select.value = select.options[0].value; // Устанавливаем первое значение select
    input.value = 0; // Устанавливаем значение input в 0

    table.appendChild(newRow); // Добавляем новую строку в таблицу
}

// Функция для удаления строки в таблицу материалов
function removeMaterialRow(btn) {
    const row = btn.parentNode.parentNode;
    row.parentNode.removeChild(row);
}