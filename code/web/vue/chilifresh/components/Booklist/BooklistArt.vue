<template>
	<svg
		class="booklistArt"
		:viewBox="`0 0 ${width} ${height}`"
		preserveAspectRatio="xMidYMid slice"
		aria-hidden="true"
		focusable="false"
	>
		<defs>
			<linearGradient :id="gradId" x1="0" y1="0" x2="1" y2="1">
				<stop offset="0" :stop-color="art.from" />
				<stop offset="1" :stop-color="art.to" />
			</linearGradient>
		</defs>
		<rect :width="width" :height="height" :fill="`url(#${gradId})`" />
		<g :fill="art.ink" :stroke="art.ink">
			<component :is="s.tag" v-for="(s, i) in art.shapes" :key="i" v-bind="s.attrs" />
		</g>
	</svg>
</template>

<script setup>
import { computed } from 'vue';

// A soft, decorative picture for a booklist card. Everything is derived from the
// seed, so the same booklist always gets the same picture.
const props = defineProps({
	seed: {
		type: [String, Number],
		required: true,
	},
	width: {
		type: Number,
		default: 140,
	},
	height: {
		type: Number,
		default: 140,
	},
});

const MOTIFS = ['shelf', 'stack', 'dots', 'waves', 'rings', 'confetti', 'stripes', 'hills', 'grid'];

// FNV-1a hash, then mulberry32 as a small seeded random number generator.
function hash(str) {
	let h = 2166136261;
	for (let i = 0; i < str.length; i++) {
		h ^= str.charCodeAt(i);
		h = Math.imul(h, 16777619);
	}
	return h >>> 0;
}

function rng(seed) {
	let a = seed;
	return () => {
		a = (a + 0x6d2b79f5) | 0;
		let t = Math.imul(a ^ (a >>> 15), 1 | a);
		t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
		return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
	};
}

const filled = (tag, attrs) => ({ tag, attrs: { stroke: 'none', ...attrs } });
const outlined = (tag, attrs) => ({ tag, attrs: { fill: 'none', ...attrs } });

const DRAW = {
	// Book spines standing on a shelf along the bottom edge.
	shelf(W, H, r) {
		const out = [];
		let x = r(8, 40);
		while (x < W - 10) {
			const w = r(8, 18);
			const h = Math.min(H - 6, r(Math.max(28, H * 0.35), Math.max(62, H * 0.8)));
			const tilt = r(0, 1) < 0.08 ? r(-14, -8) : 0;
			out.push(filled('rect', {
				x, y: H - h, width: w, height: h, rx: 1.5, opacity: r(0.18, 0.38),
				transform: tilt ? `rotate(${tilt} ${x + w} ${H})` : null,
			}));
			x += w + r(1.5, 4);
			if (r(0, 1) < 0.12) {
				x += r(14, 40);
			}
		}
		return out;
	},
	// A few piles of books lying flat.
	stack(W, H, r) {
		const out = [];
		const piles = Math.max(2, Math.round(W / 110));
		for (let p = 0; p < piles; p++) {
			const cx = (W / piles) * (p + 0.5) + r(-15, 15);
			let y = H;
			const count = Math.floor(r(3, Math.max(7, H / 12)));
			for (let i = 0; i < count && y > 8; i++) {
				const h = r(6, 10);
				const w = r(46, 72);
				y -= h + 1;
				out.push(filled('rect', { x: cx - w / 2 + r(-5, 5), y, width: w, height: h, rx: 1.5, opacity: r(0.18, 0.36) }));
			}
		}
		return out;
	},
	dots(W, H, r) {
		const out = [];
		const n = Math.round((W * H) / 900);
		for (let i = 0; i < n; i++) {
			out.push(filled('circle', { cx: r(0, W), cy: r(0, H), r: r(2, 11), opacity: r(0.12, 0.32) }));
		}
		return out;
	},
	waves(W, H, r) {
		const out = [];
		const amp = r(5, 11);
		const len = r(50, 90);
		const phase = r(0, len);
		const rows = Math.ceil(H / 15);
		for (let row = 0; row < rows; row++) {
			const y = 12 + row * 15;
			let d = `M ${-phase} ${y}`;
			for (let x = -phase; x < W + len; x += len) {
				d += ` q ${len / 4} ${-amp} ${len / 2} 0 t ${len / 2} 0`;
			}
			out.push(outlined('path', { d, opacity: 0.16 + (row % 5) * 0.04, 'stroke-width': 2 }));
		}
		return out;
	},
	rings(W, H, r) {
		const out = [];
		const cx = r(W * 0.55, W);
		const cy = r(0, H);
		const max = Math.hypot(W, H);
		for (let rad = 10; rad < max; rad += r(10, 16)) {
			out.push(outlined('circle', { cx, cy, r: rad, opacity: Math.max(0.08, 0.34 - rad / 900), 'stroke-width': 1.5 }));
		}
		return out;
	},
	// Small tilted squares, triangles and dashes.
	confetti(W, H, r) {
		const out = [];
		const n = Math.round((W * H) / 700);
		for (let i = 0; i < n; i++) {
			const x = r(0, W);
			const y = r(0, H);
			const s = r(4, 9);
			const rot = `rotate(${r(0, 360)} ${x} ${y})`;
			const o = r(0.2, 0.4);
			const kind = Math.floor(r(0, 3));
			if (kind === 0) {
				out.push(filled('rect', { x: x - s / 2, y: y - s / 2, width: s, height: s, opacity: o, transform: rot }));
			} else if (kind === 1) {
				out.push(filled('polygon', { points: `${x},${y - s} ${x + s},${y + s * 0.7} ${x - s},${y + s * 0.7}`, opacity: o, transform: rot }));
			} else {
				out.push(filled('rect', { x: x - s, y: y - 1.5, width: s * 2, height: 3, rx: 1.5, opacity: o, transform: rot }));
			}
		}
		return out;
	},
	stripes(W, H, r) {
		const out = [];
		const angle = r(0, 1) < 0.5 ? 35 : -35;
		const gap = r(14, 24);
		const max = Math.hypot(W, H);
		for (let x = -max; x < max * 2; x += gap) {
			out.push(filled('rect', {
				x, y: -max, width: r(3, gap * 0.5), height: max * 3, opacity: r(0.1, 0.24),
				transform: `rotate(${angle} ${W / 2} ${H / 2})`,
			}));
		}
		return out;
	},
	// Layered rolling hills.
	hills(W, H, r) {
		const out = [];
		for (let layer = 0; layer < 3; layer++) {
			const base = H * (0.45 + layer * 0.18);
			const len = r(70, 140);
			let d = `M 0 ${H} L 0 ${base}`;
			for (let x = 0; x < W + len; x += len) {
				d += ` Q ${x + len / 2} ${base - r(8, 26)} ${x + len} ${base + r(-6, 6)}`;
			}
			d += ` L ${W + len} ${H} Z`;
			out.push(filled('path', { d, opacity: 0.14 + layer * 0.08 }));
		}
		return out;
	},
	// An even grid of dots that fades towards one side.
	grid(W, H, r) {
		const out = [];
		const step = r(11, 16);
		const fromRight = r(0, 1) < 0.5;
		for (let x = step / 2; x < W; x += step) {
			for (let y = step / 2; y < H; y += step) {
				const t = fromRight ? x / W : 1 - x / W;
				out.push(filled('circle', { cx: x, cy: y, r: 1.8, opacity: 0.05 + t * 0.4 }));
			}
		}
		return out;
	},
};

const gradId = computed(() => `booklistArt-${hash(String(props.seed)).toString(36)}-${props.width}x${props.height}`);

const art = computed(() => {
	const rand = rng(hash(String(props.seed)));
	const between = (min, max) => min + rand() * (max - min);
	const hue = Math.floor(rand() * 360);
	const motif = MOTIFS[Math.floor(rand() * MOTIFS.length)];

	return {
		motif,
		shapes: DRAW[motif](props.width, props.height, between),
		from: `hsl(${hue}, 45%, 92%)`,
		to: `hsl(${(hue + 35) % 360}, 50%, 84%)`,
		ink: `hsl(${hue}, 35%, 45%)`,
	};
});
</script>

<style scoped>
.booklistArt {
	display: block;
	width: 100%;
	height: 100%;
}
</style>
