// Fungsi-fungsi untuk cart.js

// Fungsi untuk checkout produk tunggal
function checkout(id_product_cko) {
  var btn_cko = "button_checkout" + id_product_cko;
  var load_cko = "loading_checkout" + id_product_cko;

  var data_checkout_cart = new FormData();
  data_checkout_cart.append("id_product", id_product_cko);
  data_checkout_cart.append("tipe_checkout", "keranjang");
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function () {
    if (this.readyState == 1) {
      document.getElementById(btn_cko).style.display = "none";
      document.getElementById(load_cko).style.display = "flex";
    }
    if (this.readyState == 4 && this.status == 200) {
      document.getElementById("res").innerHTML = this.responseText;
      document.getElementById(btn_cko).style.display = "flex";
      document.getElementById(load_cko).style.display = "none";
      var getscriptres = document.getElementsByTagName("script");
      for (var i = 0; i < getscriptres.length - 0; i++) {
        if (getscriptres[i + 0].text != null) eval(getscriptres[i + 0].text);
      }
    }
  };
  xhttp.open("POST", "../system/cart/checkout.php", true);
  xhttp.send(data_checkout_cart);
}

// Fungsi untuk checkout semua produk sekaligus
function checkoutAll() {
  console.log("Checkout all products");
  // Tampilkan loading dan sembunyikan tombol
  document.getElementById("checkout-all-btn").style.display = "none";
  document.getElementById("loading-checkout-all").style.display = "flex";

  // Buat data untuk checkout semua
  var data_checkout_all = new FormData();
  data_checkout_all.append("checkout_all", "true");

  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function () {
    if (this.readyState == 4 && this.status == 200) {
      document.getElementById("res").innerHTML = this.responseText;
      document.getElementById("checkout-all-btn").style.display = "flex";
      document.getElementById("loading-checkout-all").style.display = "none";

      // Jalankan script apa pun yang dikembalikan oleh server
      var getscriptres = document.getElementsByTagName("script");
      for (var i = 0; i < getscriptres.length - 0; i++) {
        if (getscriptres[i + 0].text != null) eval(getscriptres[i + 0].text);
      }
    }
  };
  xhttp.open("POST", "../system/cart/checkout.php", true);
  xhttp.send(data_checkout_all);
}

// Fungsi untuk menghapus item dari keranjang
function removecart(id_product) {
  var r_isi_cart = "isi_cart" + id_product;
  var r_icon_cart = "icon_remove_cart" + id_product;
  var r_loading_cart = "loading_remove_cart" + id_product;

  var data_remove_cart = new FormData();
  data_remove_cart.append("id_product", id_product);
  data_remove_cart.append("page_product", "cart");
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function () {
    if (this.readyState == 1) {
      document.getElementById(r_icon_cart).style.display = "none";
      document.getElementById(r_loading_cart).style.display = "block";
    }
    if (this.readyState == 4 && this.status == 200) {
      document.getElementById("res").innerHTML = this.responseText;
      document.getElementById(r_icon_cart).style.display = "block";
      document.getElementById(r_loading_cart).style.display = "none";
      document.getElementById(r_isi_cart).style.display = "none";

      // Update jumlah dan total harga setelah menghapus item
      updateCartCountAndTotal();

      var getscriptres = document.getElementsByTagName("script");
      for (var i = 0; i < getscriptres.length - 0; i++) {
        if (getscriptres[i + 0].text != null) eval(getscriptres[i + 0].text);
      }
    }
  };
  xhttp.open("POST", "../system/cart/remove.php", true);
  xhttp.send(data_remove_cart);
}

// Fungsi untuk mengupdate jumlah item di keranjang dan total harga
function updateCartCountAndTotal() {
  // Hitung jumlah item yang masih ada di keranjang
  var cartItems = document.querySelectorAll(".isi_cart");
  var visibleItems = Array.from(cartItems).filter(function (item) {
    return item.style.display !== "none";
  });

  // Update jumlah di header
  var headerCartCount = document.querySelector("#header_cart span");
  if (headerCartCount) {
    headerCartCount.textContent = visibleItems.length;
  }

  // Jika tidak ada item lagi, tampilkan pesan keranjang kosong
  if (visibleItems.length === 0) {
    var boxIsiCart = document.querySelector(".box_isi_cart");
    if (boxIsiCart) {
      boxIsiCart.innerHTML =
        '<div class="box_cart_0">' +
        '<img src="../assets/icons/shopping-cart.svg" class="cart_0">' +
        '<p class="p_cart_0">Belum Ada Produk Di Keranjang</p>' +
        "</div>";
    }

    // Sembunyikan container checkout all
    var checkoutAllContainer = document.querySelector(
      ".checkout-all-container"
    );
    if (checkoutAllContainer) {
      checkoutAllContainer.style.display = "none";
    }
  }

  // Jika masih ada item, update total harga
  if (visibleItems.length > 0) {
    var totalHarga = 0;
    visibleItems.forEach(function (item) {
      var hargaText = item.querySelector(".box_total_harga h1").textContent;
      hargaText = hargaText.replace("Rp", "").replace(/\./g, "").trim();
      var harga = parseInt(hargaText, 10);
      totalHarga += isNaN(harga) ? 0 : harga;
    });

    // Update total harga di checkout all
    var totalPriceAll = document.querySelector(".total-all-price");
    if (totalPriceAll) {
      totalPriceAll.textContent = "Rp " + formatRupiah(totalHarga);
    }
  }
}

// Fungsi untuk format angka ke format Rupiah
function formatRupiah(angka) {
  return new Intl.NumberFormat("id-ID").format(angka);
}
