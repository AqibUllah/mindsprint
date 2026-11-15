<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const mountEl = ref(null);
const selectedId = ref(null);
let renderer, scene, camera, controls, raycaster, pointer, frame;
const meshes = new Map();
const entries = new Map();

function setup() {
    if (!mountEl.value) return;
    scene = new THREE.Scene();
    scene.background = new THREE.Color('#eef2ea');
    camera = new THREE.PerspectiveCamera(
        45,
        mountEl.value.clientWidth / mountEl.value.clientHeight,
        0.1,
        1000,
    );
    const cam = config.value.camera ?? {};
    camera.position.set(...(cam.position ?? [6, 5, 8]));
    camera.lookAt(new THREE.Vector3(...(cam.look_at ?? [0, 0, 0])));

    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(mountEl.value.clientWidth, mountEl.value.clientHeight);
    mountEl.value.appendChild(renderer.domElement);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.target.set(...(cam.look_at ?? [0, 0, 0]));
    controls.update();

    scene.add(new THREE.AmbientLight(0xffffff, 1.4));
    const light = new THREE.DirectionalLight(0xffffff, 2.2);
    light.position.set(6, 10, 8);
    scene.add(light);

    const floor = new THREE.Mesh(
        new THREE.PlaneGeometry(24, 24),
        new THREE.MeshStandardMaterial({ color: '#dfe7db', roughness: 0.9 }),
    );
    floor.rotation.x = -Math.PI / 2;
    floor.position.y = -0.55;
    scene.add(floor);

    for (const object of config.value.objects ?? []) {
        const mesh = new THREE.Mesh(
            new THREE.BoxGeometry(1, 1, 1),
            new THREE.MeshStandardMaterial({
                color: object.color || '#38bdf8',
                roughness: 0.42,
                metalness: 0.08,
            }),
        );
        const start = object.start ?? [0, 0, 0];
        mesh.position.set(start[0], start[1], start[2]);
        mesh.userData.id = object.id;
        scene.add(mesh);
        meshes.set(object.id, mesh);
        entries.set(object.id, object);
    }

    raycaster = new THREE.Raycaster();
    pointer = new THREE.Vector2();
    renderer.domElement.addEventListener('click', pick);
    window.addEventListener('keydown', moveSelected);
    window.addEventListener('resize', resize);
    animate();
}

function animate() {
    frame = requestAnimationFrame(animate);
    controls?.update();
    renderer?.render(scene, camera);
}

function resize() {
    if (!mountEl.value || !renderer || !camera) return;
    camera.aspect = mountEl.value.clientWidth / mountEl.value.clientHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(mountEl.value.clientWidth, mountEl.value.clientHeight);
}

function pick(event) {
    if (!renderer) return;
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);
    const hit = raycaster.intersectObjects([...meshes.values()], false)[0];
    if (hit?.object) {
        selectedId.value = hit.object.userData.id;
        for (const [id, mesh] of meshes) {
            mesh.material.emissive = new THREE.Color(
                id === selectedId.value ? '#065f46' : '#000000',
            );
            mesh.material.emissiveIntensity =
                id === selectedId.value ? 0.65 : 0;
        }
    }
}

function moveSelected(event) {
    if (props.disabled || !selectedId.value) return;
    const mesh = meshes.get(selectedId.value);
    if (!mesh) return;
    const step = Number(config.value.movement_step ?? 1);
    const keys = {
        ArrowLeft: [-step, 0, 0],
        ArrowRight: [step, 0, 0],
        ArrowUp: [0, 0, -step],
        ArrowDown: [0, 0, step],
        PageUp: [0, step, 0],
        PageDown: [0, -step, 0],
    };
    const delta = keys[event.key];
    if (!delta) return;
    event.preventDefault();
    mesh.position.x = Math.round((mesh.position.x + delta[0]) * 100) / 100;
    mesh.position.y = Math.round((mesh.position.y + delta[1]) * 100) / 100;
    mesh.position.z = Math.round((mesh.position.z + delta[2]) * 100) / 100;
}

function rotateSelected() {
    if (props.disabled || !selectedId.value) return;
    const mesh = meshes.get(selectedId.value);
    if (mesh) mesh.rotation.y += Math.PI / 2;
}

function submit() {
    if (props.disabled) return;
    emit('submit', {
        objects: [...meshes.entries()].map(([id, mesh]) => ({
            id,
            position: {
                x: mesh.position.x,
                y: mesh.position.y,
                z: mesh.position.z,
            },
            rotation_y: mesh.rotation.y,
        })),
    });
}

onMounted(setup);
onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    window.removeEventListener('keydown', moveSelected);
    window.removeEventListener('resize', resize);
    renderer?.domElement.removeEventListener('click', pick);
    controls?.dispose();
    renderer?.dispose();
    scene?.traverse((object) => {
        object.geometry?.dispose?.();
        if (Array.isArray(object.material))
            object.material.forEach((material) => material.dispose?.());
        else object.material?.dispose?.();
    });
    renderer?.domElement.remove();
});
</script>

<template>
    <div class="space-y-4">
        <p class="text-sm text-slate-500">
            Click an object, then use the arrow keys to move it. Use Page Up /
            Page Down for height and the rotate button to turn it.
        </p>
        <div
            ref="mountEl"
            class="h-[420px] w-full overflow-hidden rounded-2xl border border-slate-200 bg-[#eef2ea]"
        ></div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-400">
                Selected:
                <b class="text-slate-700">{{
                    selectedId
                        ? (entries.get(selectedId)?.label ?? selectedId)
                        : 'none'
                }}</b>
            </p>
            <div class="flex gap-2">
                <button
                    type="button"
                    :disabled="disabled || !selectedId"
                    @click="rotateSelected"
                    class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-600 disabled:opacity-40"
                >
                    Rotate 90°
                </button>
                <button
                    type="button"
                    :disabled="disabled"
                    @click="submit"
                    class="rounded-xl bg-[#17251f] px-6 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
                >
                    Submit scene →
                </button>
            </div>
        </div>
    </div>
</template>
