
// Highlight the selected account type

const accountOptions = document.querySelectorAll('.account-option');

accountOptions.forEach(option => {

    option.addEventListener('click', () => {

        accountOptions.forEach(item => {
            item.classList.remove('selected');
        });

        option.classList.add('selected');

    });

});


// Basic password confirmation

const signupForm = document.getElementById('signupForm');

signupForm.addEventListener('submit', function(event) {

    event.preventDefault();

    const password = document.getElementById('password').value;

    const confirmPassword =
        document.getElementById('confirmPassword').value;

    if (password !== confirmPassword) {

        alert('Passwords do not match!');

        return;

    }

    alert('Your Sign Up form is working! Database registration will be connected next.');

});
