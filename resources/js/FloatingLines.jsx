import { useEffect, useRef } from "react";
import {
    Mesh,
    OrthographicCamera,
    PlaneGeometry,
    Scene,
    ShaderMaterial,
    Vector2,
    Vector3,
    WebGLRenderer,
} from "three";
import "../css/FloatingLines.css";

const vertexShader = `
precision highp float;
void main() {
  gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
}
`;

const fragmentShader = `
precision highp float;
uniform float iTime;
uniform vec3 iResolution;
uniform float animationSpeed;
uniform bool enableTop;
uniform bool enableMiddle;
uniform bool enableBottom;
uniform int topLineCount;
uniform int middleLineCount;
uniform int bottomLineCount;
uniform float topLineDistance;
uniform float middleLineDistance;
uniform float bottomLineDistance;
uniform vec3 topWavePosition;
uniform vec3 middleWavePosition;
uniform vec3 bottomWavePosition;
uniform vec2 iMouse;
uniform bool interactive;
uniform float bendRadius;
uniform float bendStrength;
uniform float bendInfluence;
uniform bool parallax;
uniform float parallaxStrength;
uniform vec2 parallaxOffset;
uniform vec3 lineGradient[8];
uniform int lineGradientCount;

mat2 rotate(float r) { return mat2(cos(r), sin(r), -sin(r), cos(r)); }

vec3 getLineColor(float t, vec3 baseColor) {
  if (lineGradientCount <= 0) return baseColor;
  if (lineGradientCount == 1) return lineGradient[0];
  float clampedT = clamp(t, 0.0, 0.9999);
  float scaled = clampedT * float(lineGradientCount - 1);
  int idx = int(floor(scaled));
  float f = fract(scaled);
  int idx2 = min(idx + 1, lineGradientCount - 1);
  return mix(lineGradient[idx], lineGradient[idx2], f) * 0.5;
}

float wave(vec2 uv, float offset, vec2 screenUv, vec2 mouseUv, bool shouldBend) {
  float time = iTime * animationSpeed;
  float amp = sin(offset + time * 0.2) * 0.3;
  float y = sin(uv.x + offset + time * 0.1) * amp;
  if (shouldBend) {
    vec2 d = screenUv - mouseUv;
    float influence = exp(-dot(d, d) * bendRadius);
    y += (mouseUv.y - screenUv.y) * influence * bendStrength * bendInfluence;
  }
  return 0.0175 / max(abs(uv.y - y) + 0.01, 1e-3) + 0.01;
}

void mainImage(out vec4 fragColor, in vec2 fragCoord) {
  vec2 baseUv = (2.0 * fragCoord - iResolution.xy) / iResolution.y;
  baseUv.y *= -1.0;
  if (parallax) baseUv += parallaxOffset;
  vec3 col = vec3(0.0);
  vec2 mouseUv = interactive ? (2.0 * iMouse - iResolution.xy) / iResolution.y * vec2(1, -1) : vec2(0.0);
  
  if (enableBottom) {
    for (int i = 0; i < bottomLineCount; ++i) {
      float t = float(i) / max(float(bottomLineCount - 1), 1.0);
      vec2 ruv = baseUv * rotate(bottomWavePosition.z * log(length(baseUv) + 1.0));
      col += getLineColor(t, vec3(0.0)) * wave(ruv + vec2(bottomLineDistance * float(i) + bottomWavePosition.x, bottomWavePosition.y), 1.5 + 0.2 * float(i), baseUv, mouseUv, interactive) * 0.2;
    }
  }
  if (enableMiddle) {
    for (int i = 0; i < middleLineCount; ++i) {
      float t = float(i) / max(float(middleLineCount - 1), 1.0);
      vec2 ruv = baseUv * rotate(middleWavePosition.z * log(length(baseUv) + 1.0));
      col += getLineColor(t, vec3(0.0)) * wave(ruv + vec2(middleLineDistance * float(i) + middleWavePosition.x, middleWavePosition.y), 2.0 + 0.15 * float(i), baseUv, mouseUv, interactive);
    }
  }
  if (enableTop) {
    for (int i = 0; i < topLineCount; ++i) {
      float t = float(i) / max(float(topLineCount - 1), 1.0);
      vec2 ruv = baseUv * rotate(topWavePosition.z * log(length(baseUv) + 1.0));
      ruv.x *= -1.0;
      col += getLineColor(t, vec3(0.0)) * wave(ruv + vec2(topLineDistance * float(i) + topWavePosition.x, topWavePosition.y), 1.0 + 0.2 * float(i), baseUv, mouseUv, interactive) * 0.1;
    }
  }
  fragColor = vec4(col, 1.0);
}

void main() {
  vec4 color = vec4(0.0);
  mainImage(color, gl_FragCoord.xy);
  float alpha = max(color.r, max(color.g, color.b));
  gl_FragColor = vec4(color.rgb, alpha * 1.5);
}
`;

const DEFAULT_GRADIENT = ["#7c3aed", "#4f46e5", "#2563eb", "#0891b2"];

export default function FloatingLines({
    linesGradient = DEFAULT_GRADIENT,
    animationSpeed = 1,
    ...props
}) {
    const containerRef = useRef(null);

    useEffect(() => {
        const container = containerRef.current;
        if (!container) return;

        const gradient =
            Array.isArray(linesGradient) && linesGradient.length > 0
                ? linesGradient
                : DEFAULT_GRADIENT;

        const scene = new Scene();
        const camera = new OrthographicCamera(-1, 1, 1, -1, 0, 1);
        const renderer = new WebGLRenderer({ antialias: true, alpha: true });
        renderer.setClearColor(0x000000, 0);
        container.appendChild(renderer.domElement);

        const geometry = new PlaneGeometry(2, 2);

        const parseHexToVec3 = (hex) => {
            try {
                const clean = hex.replace("#", "");
                const r = parseInt(clean.slice(0, 2), 16) / 255;
                const g = parseInt(clean.slice(2, 4), 16) / 255;
                const b = parseInt(clean.slice(4, 6), 16) / 255;
                return new Vector3(
                    isNaN(r) ? 0 : r,
                    isNaN(g) ? 0 : g,
                    isNaN(b) ? 0 : b,
                );
            } catch {
                return new Vector3(0.5, 0.2, 1.0);
            }
        };

        const gradientVectors = gradient.map(parseHexToVec3);
        while (gradientVectors.length < 8) {
            gradientVectors.push(new Vector3(0, 0, 0));
        }

        const uniforms = {
            iTime: { value: 0 },
            iResolution: { value: new Vector3(1, 1, 1) },
            animationSpeed: { value: animationSpeed },
            enableTop: { value: true },
            enableMiddle: { value: true },
            enableBottom: { value: true },
            topLineCount: { value: 6 },
            middleLineCount: { value: 8 },
            bottomLineCount: { value: 6 },
            topLineDistance: { value: 0.05 },
            middleLineDistance: { value: 0.04 },
            bottomLineDistance: { value: 0.05 },
            topWavePosition: { value: new Vector3(10, 0.5, -0.4) },
            middleWavePosition: { value: new Vector3(5, 0, 0.2) },
            bottomWavePosition: { value: new Vector3(2, -0.7, 0.4) },
            iMouse: { value: new Vector2(-1000, -1000) },
            interactive: { value: true },
            bendRadius: { value: 5.0 },
            bendStrength: { value: -0.5 },
            bendInfluence: { value: 1.0 },
            parallax: { value: true },
            parallaxStrength: { value: 0.2 },
            parallaxOffset: { value: new Vector2(0, 0) },
            lineGradient: { value: gradientVectors },
            lineGradientCount: { value: gradient.length },
        };

        const material = new ShaderMaterial({
            uniforms,
            vertexShader,
            fragmentShader,
            transparent: true,
        });
        const mesh = new Mesh(geometry, material);
        scene.add(mesh);

        const startTime = performance.now();
        let animFrameId;

        const animate = () => {
            uniforms.iTime.value = (performance.now() - startTime) / 1000;
            renderer.render(scene, camera);
            animFrameId = requestAnimationFrame(animate);
        };
        animate();

        const handleMouseMove = (e) => {
            const rect = container.getBoundingClientRect();
            uniforms.iMouse.value.set(
                e.clientX - rect.left,
                container.clientHeight - (e.clientY - rect.top),
            );
        };
        container.addEventListener("mousemove", handleMouseMove);

        const handleResize = () => {
            renderer.setSize(container.clientWidth, container.clientHeight);
            uniforms.iResolution.value.set(
                container.clientWidth,
                container.clientHeight,
                1,
            );
        };
        window.addEventListener("resize", handleResize);
        handleResize();

        return () => {
            cancelAnimationFrame(animFrameId);
            window.removeEventListener("resize", handleResize);
            container.removeEventListener("mousemove", handleMouseMove);
            if (container.contains(renderer.domElement)) {
                container.removeChild(renderer.domElement);
            }
            renderer.dispose();
            geometry.dispose();
            material.dispose();
        };
    }, []);

    return <div ref={containerRef} className="floating-lines-container" />;
}
