import { useRef, useEffect, useCallback, useState } from "react";
import { gsap } from "gsap";
import "../css/MagicBento.css";

const DEFAULT_PARTICLE_COUNT = 12;
const DEFAULT_SPOTLIGHT_RADIUS = 300;
const DEFAULT_GLOW_COLOR = "132, 0, 255";
const MOBILE_BREAKPOINT = 768;

// MODIFIKASI: Mengubah warna hitam pekat menjadi warna hitam semi-transparan (rgba)
const GLASS_COLOR = "rgba(18, 15, 23, 0.4)";

const cardData = [
    {
        color: GLASS_COLOR,
        title: "Analisis Real-time",
        description:
            "Proses pemindaian teks berjalan instan dalam hitungan detik tanpa hambatan.",
        label: "Kecepatan",
    },
    {
        color: GLASS_COLOR,
        title: "Explainable AI",
        description:
            "Transparansi logika melalui pembobotan TF-IDF yang menyorot kata provokatif.",
        label: "Teknologi",
    },
    {
        color: GLASS_COLOR,
        title: "Integrasi Fakta",
        description:
            "Terkoneksi dengan ribuan arsip berita palsu dari sumber tepercaya (MAFINDO).",
        label: "Database",
    },
    {
        color: GLASS_COLOR,
        title: "Cosine Similarity",
        description:
            "Pencocokan pola jarak vektor matematis untuk memastikan akurasi tingkat tinggi.",
        label: "Akurasi",
    },
    {
        color: GLASS_COLOR,
        title: "Auto-Debunking",
        description:
            "Secara otomatis menghasilkan pesan balasan fakta yang siap disalin pengguna.",
        label: "Praktis",
    },
    {
        color: GLASS_COLOR,
        title: "Privasi Terjaga",
        description:
            "Riwayat pemindaian hanya disimpan di sesi perambanmu, aman dari kebocoran.",
        label: "Keamanan",
    },
];

const createParticleElement = (x, y, color = DEFAULT_GLOW_COLOR) => {
    const el = document.createElement("div");
    el.className = "particle";
    el.style.cssText = `
    position: absolute;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: rgba(${color}, 1);
    box-shadow: 0 0 6px rgba(${color}, 0.6);
    pointer-events: none;
    z-index: 100;
    left: ${x}px;
    top: ${y}px;
  `;
    return el;
};

const calculateSpotlightValues = (radius) => ({
    proximity: radius * 0.5,
    fadeDistance: radius * 0.75,
});

const updateCardGlowProperties = (card, mouseX, mouseY, glow, radius) => {
    const rect = card.getBoundingClientRect();
    const relativeX = ((mouseX - rect.left) / rect.width) * 100;
    const relativeY = ((mouseY - rect.top) / rect.height) * 100;

    card.style.setProperty("--glow-x", `${relativeX}%`);
    card.style.setProperty("--glow-y", `${relativeY}%`);
    card.style.setProperty("--glow-intensity", glow.toString());
    card.style.setProperty("--glow-radius", `${radius}px`);
};

const ParticleCard = ({
    children,
    className = "",
    disableAnimations = false,
    style,
    particleCount = DEFAULT_PARTICLE_COUNT,
    glowColor = DEFAULT_GLOW_COLOR,
    enableTilt = true,
    clickEffect = false,
    enableMagnetism = false,
}) => {
    const cardRef = useRef(null);
    const particlesRef = useRef([]);
    const timeoutsRef = useRef([]);
    const isHoveredRef = useRef(false);
    const memoizedParticles = useRef([]);
    const particlesInitialized = useRef(false);
    const magnetismAnimationRef = useRef(null);

    const initializeParticles = useCallback(() => {
        if (particlesInitialized.current || !cardRef.current) return;
        const { width, height } = cardRef.current.getBoundingClientRect();
        memoizedParticles.current = Array.from({ length: particleCount }, () =>
            createParticleElement(
                Math.random() * width,
                Math.random() * height,
                glowColor,
            ),
        );
        particlesInitialized.current = true;
    }, [particleCount, glowColor]);

    const clearAllParticles = useCallback(() => {
        timeoutsRef.current.forEach(clearTimeout);
        timeoutsRef.current = [];
        magnetismAnimationRef.current?.kill();

        particlesRef.current.forEach((particle) => {
            gsap.to(particle, {
                scale: 0,
                opacity: 0,
                duration: 0.3,
                ease: "back.in(1.7)",
                onComplete: () => {
                    particle.parentNode?.removeChild(particle);
                },
            });
        });
        particlesRef.current = [];
    }, []);

    const animateParticles = useCallback(() => {
        if (!cardRef.current || !isHoveredRef.current) return;
        if (!particlesInitialized.current) {
            initializeParticles();
        }

        memoizedParticles.current.forEach((particle, index) => {
            const timeoutId = setTimeout(() => {
                if (!isHoveredRef.current || !cardRef.current) return;
                const clone = particle.cloneNode(true);
                cardRef.current.appendChild(clone);
                particlesRef.current.push(clone);

                gsap.fromTo(
                    clone,
                    { scale: 0, opacity: 0 },
                    {
                        scale: 1,
                        opacity: 1,
                        duration: 0.3,
                        ease: "back.out(1.7)",
                    },
                );
                gsap.to(clone, {
                    x: (Math.random() - 0.5) * 100,
                    y: (Math.random() - 0.5) * 100,
                    rotation: Math.random() * 360,
                    duration: 2 + Math.random() * 2,
                    ease: "none",
                    repeat: -1,
                    yoyo: true,
                });
                gsap.to(clone, {
                    opacity: 0.3,
                    duration: 1.5,
                    ease: "power2.inOut",
                    repeat: -1,
                    yoyo: true,
                });
            }, index * 100);
            timeoutsRef.current.push(timeoutId);
        });
    }, [initializeParticles]);

    useEffect(() => {
        if (disableAnimations || !cardRef.current) return;
        const element = cardRef.current;

        const handleMouseEnter = () => {
            isHoveredRef.current = true;
            animateParticles();
        };

        const handleMouseLeave = () => {
            isHoveredRef.current = false;
            clearAllParticles();
        };

        element.addEventListener("mouseenter", handleMouseEnter);
        element.addEventListener("mouseleave", handleMouseLeave);

        return () => {
            isHoveredRef.current = false;
            element.removeEventListener("mouseenter", handleMouseEnter);
            element.removeEventListener("mouseleave", handleMouseLeave);
            clearAllParticles();
        };
    }, [animateParticles, clearAllParticles, disableAnimations]);

    return (
        <div
            ref={cardRef}
            className={`${className} particle-container`}
            style={{
                ...style,
                position: "relative",
                overflow: "hidden",
                // MODIFIKASI: Menambahkan efek blur untuk kaca
                backdropFilter: "blur(12px)",
                WebkitBackdropFilter: "blur(12px)",
                border: "1px solid rgba(255,255,255,0.1)",
            }}
        >
            {children}
        </div>
    );
};

const GlobalSpotlight = ({
    gridRef,
    disableAnimations = false,
    enabled = true,
    spotlightRadius = DEFAULT_SPOTLIGHT_RADIUS,
    glowColor = DEFAULT_GLOW_COLOR,
}) => {
    const spotlightRef = useRef(null);

    useEffect(() => {
        if (disableAnimations || !gridRef?.current || !enabled) return;

        const spotlight = document.createElement("div");
        spotlight.className = "global-spotlight";
        spotlight.style.cssText = `
      position: fixed; width: 800px; height: 800px; border-radius: 50%; pointer-events: none;
      background: radial-gradient(circle, rgba(${glowColor}, 0.15) 0%, rgba(${glowColor}, 0.08) 15%, transparent 70%);
      z-index: 200; opacity: 0; transform: translate(-50%, -50%); mix-blend-mode: screen;
    `;
        document.body.appendChild(spotlight);
        spotlightRef.current = spotlight;

        const handleMouseMove = (e) => {
            if (!spotlightRef.current || !gridRef.current) return;
            const section = gridRef.current.closest(".bento-section");
            const rect = section?.getBoundingClientRect();
            const mouseInside =
                rect &&
                e.clientX >= rect.left &&
                e.clientX <= rect.right &&
                e.clientY >= rect.top &&
                e.clientY <= rect.bottom;

            const cards = gridRef.current.querySelectorAll(".magic-bento-card");

            if (!mouseInside) {
                gsap.to(spotlightRef.current, { opacity: 0, duration: 0.3 });
                cards.forEach((card) => {
                    card.style.setProperty("--glow-intensity", "0");
                });
                return;
            }

            const { proximity, fadeDistance } =
                calculateSpotlightValues(spotlightRadius);
            let minDistance = Infinity;

            cards.forEach((card) => {
                const cardRect = card.getBoundingClientRect();
                const centerX = cardRect.left + cardRect.width / 2;
                const centerY = cardRect.top + cardRect.height / 2;
                const distance =
                    Math.hypot(e.clientX - centerX, e.clientY - centerY) -
                    Math.max(cardRect.width, cardRect.height) / 2;
                const effectiveDistance = Math.max(0, distance);
                minDistance = Math.min(minDistance, effectiveDistance);

                let glowIntensity = 0;
                if (effectiveDistance <= proximity) glowIntensity = 1;
                else if (effectiveDistance <= fadeDistance)
                    glowIntensity =
                        (fadeDistance - effectiveDistance) /
                        (fadeDistance - proximity);

                updateCardGlowProperties(
                    card,
                    e.clientX,
                    e.clientY,
                    glowIntensity,
                    spotlightRadius,
                );
            });

            gsap.to(spotlightRef.current, {
                left: e.clientX,
                top: e.clientY,
                duration: 0.1,
            });
            const targetOpacity =
                minDistance <= proximity
                    ? 0.8
                    : minDistance <= fadeDistance
                      ? ((fadeDistance - minDistance) /
                            (fadeDistance - proximity)) *
                        0.8
                      : 0;
            gsap.to(spotlightRef.current, {
                opacity: targetOpacity,
                duration: 0.2,
            });
        };

        document.addEventListener("mousemove", handleMouseMove);
        return () => {
            document.removeEventListener("mousemove", handleMouseMove);
            spotlightRef.current?.parentNode?.removeChild(spotlightRef.current);
        };
    }, [gridRef, disableAnimations, enabled, spotlightRadius, glowColor]);

    return null;
};

export default function MagicBento({
    textAutoHide = true,
    enableStars = true,
    enableSpotlight = true,
    enableBorderGlow = true,
    glowColor = DEFAULT_GLOW_COLOR,
}) {
    const gridRef = useRef(null);

    return (
        <>
            {enableSpotlight && (
                <GlobalSpotlight gridRef={gridRef} glowColor={glowColor} />
            )}
            <div className="card-grid bento-section" ref={gridRef}>
                {cardData.map((card, index) => (
                    <ParticleCard
                        key={index}
                        className={`magic-bento-card ${enableBorderGlow ? "magic-bento-card--border-glow" : ""}`}
                        style={{
                            backgroundColor: card.color,
                            "--glow-color": glowColor,
                        }}
                    >
                        <div className="magic-bento-card__header">
                            <div className="magic-bento-card__label">
                                {card.label}
                            </div>
                        </div>
                        <div className="magic-bento-card__content">
                            <h2 className="magic-bento-card__title">
                                {card.title}
                            </h2>
                            <p className="magic-bento-card__description">
                                {card.description}
                            </p>
                        </div>
                    </ParticleCard>
                ))}
            </div>
        </>
    );
}
