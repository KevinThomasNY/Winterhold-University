/*
The moving 3D model at the bottom of the home page, drawn with Three.js.
The model has four animations: two fans, the flowing data and the blinking lights.
The library addresses are in the import map in home.html.
*/
import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
// The blinking lights change material colors, which Three.js can't play by itself
import { GLTFAnimationPointerExtension } from "three-animation-pointer";

// Raise the number when the model changes, so browsers drop their saved copy
const MODEL_URL = "./resources/models/Winterhold3DModel.glb?v=2";
const MODEL_SCALE = 10;
const MODEL_TURN = 2.6;

const BACKGROUND_COLOR = 0x333645;
const LIGHT_COLOR = 0xffffff;
const LIGHT_STRENGTH = 3;
const EXPOSURE = 1.1;
const SHADOW_SIZE = 1024;

// Screens narrower than this get a camera that stands further back
const SMALL_SCREEN = 850;
const CAMERA_POSITION = [-4, 5, -14];
const CAMERA_POSITION_SMALL = [-5, 5, -15];
const CAMERA_ANGLE = 75;
const MAX_PIXEL_RATIO = 2;

const scene = new THREE.Scene();
scene.background = new THREE.Color(BACKGROUND_COLOR);

const light = new THREE.DirectionalLight(LIGHT_COLOR, LIGHT_STRENGTH);
light.position.set(-2.2, 3, -4.464);
light.castShadow = true;
light.shadow.camera.far = 15;
light.shadow.mapSize.set(SHADOW_SIZE, SHADOW_SIZE);
light.shadow.normalBias = 0.05;
scene.add(light);

const camera = new THREE.PerspectiveCamera(CAMERA_ANGLE, 1, 0.1, 100);

const renderer = new THREE.WebGLRenderer({
  canvas: document.querySelector("canvas.webgl"),
  antialias: true,
});
renderer.toneMapping = THREE.NeutralToneMapping;
renderer.toneMappingExposure = EXPOSURE;
renderer.shadowMap.enabled = true;
document.getElementById("model").appendChild(renderer.domElement);

function fitToWindow() {
  const isSmall = window.innerWidth < SMALL_SCREEN;
  camera.position.set(...(isSmall ? CAMERA_POSITION_SMALL : CAMERA_POSITION));
  camera.lookAt(scene.position);
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();

  renderer.setPixelRatio(Math.min(window.devicePixelRatio, MAX_PIXEL_RATIO));
  renderer.setSize(window.innerWidth, window.innerHeight);
}
fitToWindow();
window.addEventListener("resize", fitToWindow);

let mixer = null;
const loader = new GLTFLoader();
loader.register((parser) => new GLTFAnimationPointerExtension(parser));
loader.load(MODEL_URL, ({ scene: model, animations }) => {
  model.scale.setScalar(MODEL_SCALE);
  model.rotateY(MODEL_TURN);
  model.traverse((part) => {
    if (part.isMesh) {
      // See-through parts, such as the water, would throw a solid shadow
      part.castShadow = !part.material.transparent;
      part.receiveShadow = true;
    }
  });
  scene.add(model);

  mixer = new THREE.AnimationMixer(model);
  animations.forEach((clip) => mixer.clipAction(clip).play());
});

const timer = new THREE.Timer();
timer.connect(document);
renderer.setAnimationLoop((time) => {
  timer.update(time);
  mixer?.update(timer.getDelta());
  renderer.render(scene, camera);
});
