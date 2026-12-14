
function validateBookingForm() {

    var name = document.getElementById("name").value.trim();
    var email = document.getElementById("email").value.trim();
    var phone = document.getElementById("phone").value.trim();
    var floor = document.getElementById("floor").value;
    var parkingID = document.getElementById("parkingID").value;
    var date = document.getElementById("date").value;

    var disabilityCard =
        document.getElementById("disabilityCard").value.trim();

    var cardImage =
        document.getElementById("cardImage").value;

    var message = document.getElementById("message");

    // Check required fields
    if (name === "" || email === "" || phone === "" ||
        floor === "" || parkingID === "" || date === "") {

        message.textContent = "Please fill in all required fields.";
        return false;
    }

    // Check phone number
    if (!/^[0-9]{10}$/.test(phone)) {
        message.textContent =
            "Phone number must contain exactly 10 digits.";
        return false;
    }

    // Check parking ID format and selected floor
    var parkingPattern = /^F[1-5]-P[0-9]{3}$/;

    if (!parkingPattern.test(parkingID) ||
        !parkingID.startsWith("F" + floor + "-")) {

        message.textContent = "Please select a valid parking space.";
        return false;
    }

    // Check booking date
    var today = new Date();
    var localDate = new Date(
        today.getTime() - today.getTimezoneOffset() * 60000
    ).toISOString().split("T")[0];

    if (date < localDate) {
        message.textContent = "Booking date cannot be in the past.";
        return false;
    }

    // Check special parking requirements
    var parkingNumber = Number(parkingID.slice(-3));
    var isSpecial = parkingNumber >= 81;

    if (isSpecial) {

        if (disabilityCard === "" || cardImage === "") {
            message.textContent =
                "Disability card number and image are required.";
            return false;
        }

    }

    // All checks passed
    message.textContent = "";

    return true;
}
