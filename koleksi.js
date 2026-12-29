
const cariJudul = document.getElementById("cariJudul");
const cariPenulis = document.getElementById("cariPenulis");
const filterGenre = document.getElementById("filterGenre");
const filterStatus = document.getElementById("filterStatus");
const tombolCari = document.getElementById("tombolCari");
const tabelKoleksi = document.getElementById("tabelKoleksi");

// Mengambil data baris tabel dari database
const dataKoleksi = Array.from(tabelKoleksi.querySelectorAll("tr"));

function tampilkanKoleksi() {
    const kataKunci = cariJudul.value.toLowerCase().trim();
    const penulisDipilih = cariPenulis.value.toLowerCase().trim();
    const genreDipilih = filterGenre.value.toLowerCase().trim();
    const statusDipilih = filterStatus.value.toLowerCase().trim();
    let jumlahDitemukan = 0;

    tabelKoleksi.innerHTML = "";

    dataKoleksi.forEach(function(baris) {
        const judul = baris.cells[1].textContent.toLowerCase().trim();
        const genre = baris.cells[2].textContent.toLowerCase().trim();
        const penulis = baris.cells[3].textContent.toLowerCase().trim();
        const status = baris.cells[7].textContent.toLowerCase().trim();

        const cocokJudul = judul.includes(kataKunci);
        const cocokPenulis = penulis.includes(penulisDipilih);

        const cocokGenre = genreDipilih === "" ||
            genre.includes(genreDipilih);

        const cocokStatus = statusDipilih === "" ||
            status === statusDipilih;

        if (
            cocokJudul &&
            cocokPenulis &&
            cocokGenre &&
            cocokStatus
        ) {
            tabelKoleksi.appendChild(baris.cloneNode(true));
            jumlahDitemukan++;
        }
    });
    // Menampilkan pesan jika data tidak ditemukan
    if (jumlahDitemukan === 0) {
        tabelKoleksi.innerHTML = `
            <tr>
                <td colspan="9" class="text-center text-danger py-3">
                    Koleksi tidak ditemukan.
                </td>
            </tr>
        `;
    }
}
// Tombol Cari
tombolCari.addEventListener("click", tampilkanKoleksi);

// Pencarian menggunakan Enter
cariJudul.addEventListener("keydown", function(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        tampilkanKoleksi();
    }
});
cariPenulis.addEventListener("keydown", function(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        tampilkanKoleksi();
    }
});
