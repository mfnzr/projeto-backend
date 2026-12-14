// Adiciona, altera a quantidade e remove acompanhamentos do pedido com Ajax (sem recarregar a página)

const addButton = document.getElementById("add_side_dish");
const select = document.getElementById("side_dish_select");
const quantityInput = document.getElementById("side_dish_quantity");
const list = document.getElementById("side_dish_list");
const noSideDishes = document.getElementById("no_side_dishes");
const message = document.getElementById("side_dish_message");

async function sendRequest(url, formData) {
  const response = await fetch(url, {
    method: "POST",
    headers: { Accept: "application/json" },
    body: formData,
  });

  const data = await response.json();

  if (data.error) {
    message.textContent = data.error;
    return null;
  }

  message.textContent = "";
  return data;
}

async function addSideDish() {
  const formData = new FormData();
  formData.append("side_dish_id", select.value);
  formData.append("quantity", quantityInput.value);

  const data = await sendRequest(addButton.dataset.url, formData);
  if (data === null) {
    return;
  }

  const sideDish = data.side_dish;

  const item = document.createElement("li");
  item.id = "side_dish_" + sideDish.id;
  item.className = "list-group-item d-flex justify-content-between align-items-center";

  const quantity = document.createElement("span");
  quantity.className = "side-dish-quantity";
  quantity.textContent = sideDish.quantity;

  const text = document.createElement("span");
  text.appendChild(quantity);
  text.append("x " + sideDish.name + " - " + sideDish.price);
  item.appendChild(text);

  const actions = document.createElement("div");
  actions.className = "d-flex gap-2";

  const input = document.createElement("input");
  input.type = "number";
  input.min = "1";
  input.value = sideDish.quantity;
  input.className = "form-control form-control-sm quantity-input";
  actions.appendChild(input);

  const updateButton = document.createElement("button");
  updateButton.type = "button";
  updateButton.className = "btn btn-sm btn-outline-primary update-side-dish";
  updateButton.dataset.url = addButton.dataset.url + "/" + sideDish.id;
  updateButton.textContent = "Alterar";
  updateButton.addEventListener("click", updateSideDish);
  actions.appendChild(updateButton);

  const removeButton = document.createElement("button");
  removeButton.type = "button";
  removeButton.className = "btn btn-sm btn-outline-danger remove-side-dish";
  removeButton.dataset.url = addButton.dataset.url + "/" + sideDish.id;
  removeButton.innerHTML = '<i class="bi bi-trash"></i> Remover';
  removeButton.addEventListener("click", removeSideDish);
  actions.appendChild(removeButton);

  item.appendChild(actions);
  list.appendChild(item);
  noSideDishes.classList.add("d-none");
}

async function updateSideDish(event) {
  const button = event.currentTarget;
  const item = button.closest("li");
  const input = item.querySelector(".quantity-input");

  const formData = new FormData();
  formData.append("_method", "PUT");
  formData.append("quantity", input.value);

  const data = await sendRequest(button.dataset.url, formData);
  if (data === null) {
    return;
  }

  item.querySelector(".side-dish-quantity").textContent = data.quantity;
}

async function removeSideDish(event) {
  const button = event.currentTarget;

  const formData = new FormData();
  formData.append("_method", "DELETE");

  const data = await sendRequest(button.dataset.url, formData);
  if (data === null) {
    return;
  }

  document.getElementById("side_dish_" + data.side_dish_id).remove();

  if (list.children.length === 0) {
    noSideDishes.classList.remove("d-none");
  }
}

if (addButton !== null) {
  addButton.addEventListener("click", addSideDish);
}

const updateButtons = document.querySelectorAll(".update-side-dish");
for (const button of updateButtons) {
  button.addEventListener("click", updateSideDish);
}

const removeButtons = document.querySelectorAll(".remove-side-dish");
for (const button of removeButtons) {
  button.addEventListener("click", removeSideDish);
}
