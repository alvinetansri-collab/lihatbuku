function validasiForm(form) {
    const inputs = form.querySelectorAll("[required]");
    for (let input of inputs) {
        if (input.value.trim() === "") {
            alert("Semua kolom wajib diisi!");
            input.focus();
            return false;
        }
    }
    const password = form.querySelector(
        'input[name="password"]'
    );
    if (password && password.value.length < 8) {
        alert("Password minimal 8 karakter!");
        password.focus();
        return false;
    }
    return true;
}

function konfirmasiHapus() {
    return confirm("Yakin ingin menghapus buku ini?");
}

function cariBukuLangsung() {
    const input = document.getElementById("cariLangsung");
    if (!input) return;
    const kata = input.value.toLowerCase();
    document.querySelectorAll(".book-card").forEach(card => {
        card.style.display =
            card.innerText.toLowerCase().includes(kata)
            ? ""
            : "none";
    });
}