function openTransactionModal(kode) {
    const modal = document.getElementById("transactionModal-" + kode);
    modal.classList.remove("hidden");
    modal.classList.add("flex");
    const fab = document.querySelector(".fab-buttons");
    if (fab) fab.classList.add("hidden");
}

function closeTransactionModal(kode) {
    const modal = document.getElementById("transactionModal-" + kode);
    modal.classList.remove("flex");
    modal.classList.add("hidden");
    const fab = document.querySelector(".fab-buttons");
    if (fab) fab.classList.remove("hidden");
}
