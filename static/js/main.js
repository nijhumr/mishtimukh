function setActive(selectedItem) {
    const navItems = document.querySelectorAll('.profile-nav-item');
    navItems.forEach(item => {
        item.classList.remove('active');
    });

    selectedItem.classList.add('active');
}

const orderRows = document.querySelectorAll('.order-item');
orderRows.forEach(row => {
    row.addEventListener('mouseenter', () => {
        row.style.backgroundColor = '#fafafa';
        row.style.transition = '0.3s';
    });
    row.addEventListener('mouseleave', () => {
        row.style.backgroundColor = 'transparent';
    });
});


const districtsData = {
    dhaka: ["ঢাকা", "ফরিদপুর", "গাজীপুর", "গোপালগঞ্জ", "কিশোরগঞ্জ", "মাদারীপুর", "মানিকগঞ্জ", "মুন্সীগঞ্জ", "নারায়ণগঞ্জ", "নরসিংদী", "রাজবাড়ী", "শরীয়তপুর", "টাঙ্গাইল"],
    chittagong: ["চট্টগ্রাম", "বান্দরবান", "ব্রাহ্মণবাড়িয়া", "চাঁদপুর", "কুমিল্লা", "কক্সবাজার", "ফেনী", "খাগড়াছড়ি", "লক্ষ্মীপুর", "নোয়াখালী", "রাঙ্গামাটি"],
    rajshahi: ["রাজশাহী", "বগুড়া", "জয়পুরহাট", "নওগাঁ", "নাটোর", "নবাবগঞ্জ", "পাবনা", "সিরাজগঞ্জ"],
    khulna: ["খুলনা", "বাগেরহাট", "চুয়াডাঙ্গা", "যশোর", "ঝিনাইদহ", "কুষ্টিয়া", "মাগুরা", "মেহেরপুর", "নড়াইল", "সাতক্ষীরা"],
    barishal: ["বরিশাল", "বরগুনা", "ভোলা", "ঝালকাঠি", "পটুয়াখালী", "পিরোজপুর"],
    sylhet: ["সিলেট", "হবিগঞ্জ", "মৌলভীবাজার", "সুনামগঞ্জ"],
    rangpur: ["রংপুর", "দিনাজপুর", "গাইবান্ধা", "কুড়িগ্রাম", "লালমনিরহাট", "নীলফামারী", "পঞ্চগড়", "ঠাকুরগাঁও"],
    mymensingh: ["ময়মনসিংহ", "জামালপুর", "নেত্রকোণা", "শেরপুর"]
};


function updateDistricts() {
    const divisionSelect = document.getElementById("divisionSelect");
    const districtSelect = document.getElementById("districtSelect");
    const selectedDivision = divisionSelect.value;


    districtSelect.innerHTML = "";

    if (selectedDivision === "") {

        districtSelect.disabled = true;
        const defaultOption = document.createElement("option");
        defaultOption.value = "";
        defaultOption.textContent = "প্রথমে বিভাগ নির্বাচন করুন";
        districtSelect.appendChild(defaultOption);
    } else {

        districtSelect.disabled = false;

        const defaultOption = document.createElement("option");
        defaultOption.value = "";
        defaultOption.textContent = "জেলা নির্বাচন করুন";
        districtSelect.appendChild(defaultOption);

        const districts = districtsData[selectedDivision];

        districts.forEach(function (district) {
            const option = document.createElement("option");
            option.value = district;
            option.textContent = district;
            districtSelect.appendChild(option);
        });
    }
}


document.addEventListener("DOMContentLoaded", function () {
    const viewMoreBtn = document.getElementById("viewMoreBtn");
    const extraCards = document.querySelectorAll(".extra-card");

    if (viewMoreBtn && extraCards.length > 0) {
        viewMoreBtn.addEventListener("click", function () {
            extraCards.forEach(function (card) {
                card.style.display = "block";
                card.animate([
                    { opacity: 0, transform: 'translateY(20px)' },
                    { opacity: 1, transform: 'translateY(0)' }
                ], { duration: 400, fill: 'forwards' });
            });

            viewMoreBtn.style.display = "none";
        });
    }
});


document.addEventListener("DOMContentLoaded", function () {

    // 1. Story Form Division to District Logic
    const storyDivSelect = document.getElementById("storyDivisionSelect");
    const storyDistSelect = document.getElementById("storyDistrictSelect");

    if (storyDivSelect && storyDistSelect) {
        storyDivSelect.addEventListener("change", function () {
            const selectedDivision = this.value;
            storyDistSelect.innerHTML = "";

            if (selectedDivision === "") {
                storyDistSelect.disabled = true;
                const opt = document.createElement("option");
                opt.value = "";
                opt.textContent = "প্রথমে বিভাগ নির্বাচন করুন";
                storyDistSelect.appendChild(opt);
            } else {
                storyDistSelect.disabled = false;
                const opt = document.createElement("option");
                opt.value = "";
                opt.textContent = "জেলা নির্বাচন করুন";
                storyDistSelect.appendChild(opt);

                // Assuming 'districtsData' is already defined in your main.js
                const districts = districtsData[selectedDivision];
                districts.forEach(function (district) {
                    const option = document.createElement("option");
                    option.value = district;
                    option.textContent = district;
                    storyDistSelect.appendChild(option);
                });
            }
        });
    }

    // 2. Quill Editor Initialization & Form Submit Logic
    const editorContainer = document.getElementById('quill-editor');
    const storyForm = document.getElementById('storyForm');

    if (editorContainer && storyForm) {
        const quill = new Quill('#quill-editor', {
            theme: 'snow',
            placeholder: 'মিষ্টির স্বাদ, দোকানের পরিবেশ এবং আপনার অভিজ্ঞতা এখানে লিখুন...',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['link', 'blockquote']
                ]
            }
        });

        // Copy Quill content to hidden input before submit
        storyForm.addEventListener('submit', function (e) {
            const storyContentInput = document.getElementById('story_content');
            // Get HTML content from Quill
            storyContentInput.value = quill.root.innerHTML;

            // Validation: Prevent empty submission
            if (quill.getText().trim().length === 0) {
                e.preventDefault();
                alert("দয়া করে আপনার গল্পটি লিখুন!");
            }
        });
    }
});


document.addEventListener("DOMContentLoaded", function () {

    // 1. Search Bar Redirection Logic
    const locSearchBtn = document.getElementById("locationSearchBtn");
    if (locSearchBtn) {
        locSearchBtn.addEventListener("click", function () {
            const division = document.getElementById("divisionSelect").value;
            const district = document.getElementById("districtSelect").value;
            let url = "/dessertslover/templates/district_sweets.php";

            if (division || district) {
                url += `?division=${encodeURIComponent(division)}&district=${encodeURIComponent(district)}`;
            }
            window.location.href = url;
        });
    }

    // 2. Image Gallery Lightbox Modal Logic
    const modal = document.getElementById("imageModal");
    const modalImg = document.getElementById("expandedImg");
    const closeBtn = document.getElementsByClassName("close-modal")[0];
    const zoomableImages = document.querySelectorAll(".zoomable-image");

    if (modal && zoomableImages.length > 0) {
        zoomableImages.forEach(img => {
            img.addEventListener("click", function () {
                modal.style.display = "flex";
                modalImg.src = this.src;
            });
        });

        closeBtn.addEventListener("click", function () {
            modal.style.display = "none";
        });

        // Close on outside click
        modal.addEventListener("click", function (e) {
            if (e.target !== modalImg) {
                modal.style.display = "none";
            }
        });
    }
});


document.addEventListener("DOMContentLoaded", function () {

    // --- Dynamic Cart Quantity Logic ---
    const minusBtns = document.querySelectorAll('.minus-btn');
    const plusBtns = document.querySelectorAll('.plus-btn');

    minusBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.nextElementSibling;
            let val = parseInt(input.value);
            input.value = val - 1; // Allows going to 0 to trigger deletion
            this.closest('form').submit(); // Auto-submit to update database
        });
    });

    plusBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.previousElementSibling;
            let val = parseInt(input.value);
            input.value = val + 1;
            this.closest('form').submit(); // Auto-submit to update database
        });
    });


    // --- Checkout Order Confirmation & Redirect Logic ---
    const confirmOrderBtn = document.getElementById("confirmOrderBtn");
    const orderSuccessMessage = document.getElementById("orderSuccessMessage");

    if (confirmOrderBtn && orderSuccessMessage) {
        confirmOrderBtn.addEventListener("click", function () {
            // বাটন লুকানো এবং সাকসেস মেসেজ দেখানো
            confirmOrderBtn.style.display = "none";
            orderSuccessMessage.style.display = "block";

            // ৩ সেকেন্ড (৩০০০ মিলিসেকেন্ড) পর হোম পেজে রিডিরেক্ট করা
            setTimeout(function () {
                window.location.href = '/dessertslover/templates/index.php';
            }, 3000); // আপনি চাইলে সময় বাড়াতে বা কমাতে পারেন
        });
    }

});


// ... (উপরের কার্ট, কুইল এডিটর ইত্যাদির কোডগুলো ঠিক থাকবে) ...

document.addEventListener("DOMContentLoaded", function () {

    // --- Checkout Division & District Logic ---
    const chkDivSelect = document.getElementById("checkoutDivision");
    const chkDistSelect = document.getElementById("checkoutDistrict");

    if (chkDivSelect && chkDistSelect) {
        chkDivSelect.addEventListener("change", function () {
            const selectedDivision = this.value;
            chkDistSelect.innerHTML = "";

            if (selectedDivision === "") {
                chkDistSelect.disabled = true;
                chkDistSelect.innerHTML = '<option value="">প্রথমে বিভাগ নির্বাচন করুন</option>';
            } else {
                chkDistSelect.disabled = false;
                chkDistSelect.innerHTML = '<option value="">জেলা নির্বাচন করুন</option>';
                const districts = districtsData[selectedDivision];
                districts.forEach(function (district) {
                    const option = document.createElement("option");
                    option.value = district;
                    option.textContent = district;
                    chkDistSelect.appendChild(option);
                });
            }
        });
    }

    // --- Checkout Payment Toggle Logic ---
    const payCOD = document.getElementById("payCOD");
    const payOnline = document.getElementById("payOnline");
    const msgCOD = document.getElementById("paymentMsgCOD");
    const msgOnline = document.getElementById("paymentMsgOnline");

    if (payCOD && payOnline) {
        payCOD.addEventListener("change", function () {
            if (this.checked) { msgCOD.style.display = "inline"; msgOnline.style.display = "none"; }
        });
        payOnline.addEventListener("change", function () {
            if (this.checked) { msgCOD.style.display = "none"; msgOnline.style.display = "inline"; }
        });
    }

    const sellerDivSelect = document.getElementById("sellerDivision");
    const sellerDistSelect = document.getElementById("sellerDistrict");

    if (sellerDivSelect && sellerDistSelect) {
        sellerDivSelect.addEventListener("change", function () {
            const selectedDivision = this.value;
            sellerDistSelect.innerHTML = "";

            if (selectedDivision === "") {
                sellerDistSelect.disabled = true;
                sellerDistSelect.innerHTML = '<option value="">প্রথমে বিভাগ নির্বাচন করুন</option>';
            } else {
                sellerDistSelect.disabled = false;
                sellerDistSelect.innerHTML = '<option value="">জেলা নির্বাচন করুন</option>';
                const districts = districtsData[selectedDivision];
                districts.forEach(function (district) {
                    const option = document.createElement("option");
                    option.value = district;
                    option.textContent = district;
                    sellerDistSelect.appendChild(option);
                });
            }
        });
    }


    const searchDivSelect = document.getElementById("searchDivision");
    const searchDistSelect = document.getElementById("searchDistrict");

    if (searchDivSelect && searchDistSelect) {
        
        // Function to populate district based on division
        function populateSearchDistricts(selectedDivision, preSelectedDistrict = "") {
            searchDistSelect.innerHTML = "";
            
            if (selectedDivision === "") {
                searchDistSelect.disabled = true;
                searchDistSelect.innerHTML = '<option value="">প্রথমে বিভাগ নির্বাচন করুন</option>';
            } else {
                searchDistSelect.disabled = false;
                searchDistSelect.innerHTML = '<option value="">সকল জেলা</option>';
                const districts = districtsData[selectedDivision];
                
                if(districts) {
                    districts.forEach(function (district) {
                        const option = document.createElement("option");
                        option.value = district;
                        option.textContent = district;
                        if(district === preSelectedDistrict) {
                            option.selected = true;
                        }
                        searchDistSelect.appendChild(option);
                    });
                }
            }
        }

        // On Page Load: Check if a division is already selected (from PHP GET)
        const currentDiv = searchDivSelect.value;
        const preSelectedDist = searchDistSelect.getAttribute("data-selected");
        if(currentDiv) {
            populateSearchDistricts(currentDiv, preSelectedDist);
        }

        // On Change Event
        searchDivSelect.addEventListener("change", function () {
            populateSearchDistricts(this.value);
        });
    }
});

// --- Checkout Frontend Validation ---
function validateCheckout() {
    const phone = document.getElementsByName("contact_number")[0].value;
    const sender = document.getElementById("senderNum").value;
    const trx = document.getElementById("trxId").value;
    const phoneRegex = /^01[3-9]\d{8}$/;
    const trxRegex = /^[A-Za-z0-9]{10}$/;

    if (!phoneRegex.test(phone)) { alert("সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন!"); return false; }
    if (!phoneRegex.test(sender)) { alert("সঠিক ১১ ডিজিটের সেন্ডার নম্বর দিন!"); return false; }
    if (!trxRegex.test(trx)) { alert("TrxID অবশ্যই ঠিক ১০ ডিজিট/অক্ষর হতে হবে!"); return false; }

    return true;
}