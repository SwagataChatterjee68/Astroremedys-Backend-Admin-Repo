// Import the functions you need from the SDKs you need
import { initializeApp } from "firebase/app";
import { getAnalytics } from "firebase/analytics";
// TODO: Add SDKs for Firebase products that you want to use
// https://firebase.google.com/docs/web/setup#available-libraries

// Your web app's Firebase configuration
// For Firebase JS SDK v7.20.0 and later, measurementId is optional
const firebaseConfig = {
  apiKey: "AIzaSyA0o9d2A5MA39j0r2SK7f1cE5DVCocyGpQ",
  authDomain: "astroremedys-88e04.firebaseapp.com",
  projectId: "astroremedys-88e04",
  storageBucket: "astroremedys-88e04.firebasestorage.app",
  messagingSenderId: "911570870777",
  appId: "1:911570870777:web:d02dce75f7548ea072dd28",
  measurementId: "G-G2EJ094VF8"
};

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const analytics = getAnalytics(app);