
const container = document.querySelector('.container');
const LoginLink = document.querySelector('.SignInLink');
const RegisterLink = document.querySelector('.SignUpLink');
const RegisterButton = document.querySelector('#registerBtn');

RegisterLink.addEventListener('click', () => {
    container.classList.add('active');
});

LoginLink.addEventListener('click', () => {
    container.classList.remove('active');
});
if (this.responseText === 'success') {
    alert('success', 'Registration Successful!');
    register_form.reset();
    container.classList.remove('active');
}