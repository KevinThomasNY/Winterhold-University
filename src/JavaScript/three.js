/*
The moving 3D model, drawn with Three.js. It fills the element with the id "model",
and that element's data-view picks one of the VIEWS below.
The model has four animations: two fans, the flowing data and the blinking lights.
The library addresses are in three_libraries.js.
*/
import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
// The blinking lights change material colors, which Three.js can't play by itself
import { GLTFAnimationPointerExtension } from "three-animation-pointer";

// Raise the number when the model changes, so browsers drop their saved copy
const MODEL_URL = "/resources/models/Winterhold3DModel.glb?v=2";
const MODEL_SCALE = 10;
const MODEL_TURN = 2.6;

const BACKGROUND_COLOR = 0x333645;
const LIGHT_COLOR = 0xffffff;
const LIGHT_STRENGTH = 3;
const EXPOSURE = 1.1;
const SHADOW_SIZE = 1024;

// Where the camera stands and looks. Elements narrower than SMALL_WIDTH
// get the "small" position, if there is one.
const SMALL_WIDTH = 850;
const VIEWS = {
  close: { position: [-4, 5, -14], small: [-5, 5, -15], target: [0, 0, 0], angle: 75 },
  whole: { position: [-2, 12.6, -27], target: [-2.9, 0.7, -6.2], angle: 29 },
};
const MAX_PIXEL_RATIO = 2;

const container = document.getElementById("model");
const view = VIEWS[container.dataset.view];

const scene = new THREE.Scene();
scene.background = new THREE.Color(BACKGROUND_COLOR);

const light = new THREE.DirectionalLight(LIGHT_COLOR, LIGHT_STRENGTH);
light.position.set(-2.2, 3, -4.464);
light.castShadow = true;
light.shadow.camera.far = 15;
light.shadow.mapSize.set(SHADOW_SIZE, SHADOW_SIZE);
light.shadow.normalBias = 0.05;
scene.add(light);

const camera = new THREE.PerspectiveCamera(view.angle, 1, 0.1, 100);

const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.toneMapping = THREE.NeutralToneMapping;
renderer.toneMappingExposure = EXPOSURE;
renderer.shadowMap.enabled = true;
container.appendChild(renderer.domElement);

function fitToContainer() {
  const { clientWidth: width, clientHeight: height } = container;
  const isSmall = width < SMALL_WIDTH;
  camera.position.set(...((isSmall && view.small) || view.position));
  camera.lookAt(...view.target);
  camera.aspect = width / height;
  camera.updateProjectionMatrix();

  renderer.setPixelRatio(Math.min(window.devicePixelRatio, MAX_PIXEL_RATIO));
  renderer.setSize(width, height);
}
new ResizeObserver(fitToContainer).observe(container);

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
