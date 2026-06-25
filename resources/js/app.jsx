import "./bootstrap";
import React from "react";
import { createRoot } from "react-dom/client";
import LandingPage from "./LandingPage"; // Sesuaikan path jika berkerabat

const rootElement = document.getElementById("react-root");

if (rootElement) {
    const root = createRoot(rootElement);
    root.render(<LandingPage />);
}
