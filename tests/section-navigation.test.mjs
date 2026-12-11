/**
 * Unit tests for the shared section-navigation controller (`resources/section-navigation.js`),
 * covering indicator geometry, deferred paint transitions, opaque handoff,
 * WeakMap-backed reinitialization disposal, and disconnected lifecycle guards.
 */

import assert from 'node:assert/strict';
import test from 'node:test';
import { createSectionNavigation } from '../resources/section-navigation.js';

function fixture({ nested = false } = {}) {
	let current = 0;
	let nextFrame = 0;
	let disconnected = false;
	const observers = [];
	const frames = new Map(),
		styles = new Map(),
		classes = new Set(),
		listeners = new Map();
	const observed = new Set();
	const makeLinks = () =>
		[30, 90, 160].map((left, index) => ({
			getAttribute: () => (index === current ? 'page' : null),
			left,
			width: 50,
			getBoundingClientRect() {
				return { left, bottom: 66, width: this.width };
			},
			scrollIntoView(options) {
				this.scrolled = options;
			},
		}));
	let links = makeLinks();
	const nestedIndicator = { parentNode: links[0] };
	const makeIndicator = () => ({
		isConnected: true,
		setAttribute() {},
		getBoundingClientRect: () => ({ left: 30, top: 64, width: 50 }),
		remove() {
			this.isConnected = false;
			if (directIndicator === this) directIndicator = null;
		},
	});
	let directIndicator = nested ? null : makeIndicator();
	const view = {
		getComputedStyle: () => ({ getPropertyValue: () => '2px' }),
		requestAnimationFrame(callback) {
			frames.set(++nextFrame, callback);
			return nextFrame;
		},
		cancelAnimationFrame(id) {
			frames.delete(id);
		},
		ResizeObserver: class {
			constructor(callback) {
				this.callback = callback;
				this.targets = new Set();
				this.disconnected = false;
				observers.push(this);
			}
			observe(target) {
				this.targets.add(target);
				observed.add(target);
			}
			unobserve(target) {
				this.targets.delete(target);
				if (
					!observers.some(
						(o) => !o.disconnected && o.targets.has(target)
					)
				) {
					observed.delete(target);
				}
			}
			disconnect() {
				this.disconnected = true;
				this.targets.clear();
				disconnected = observers.every((o) => o.disconnected);
				observed.clear();
				observers.forEach((o) => {
					if (!o.disconnected) {
						o.targets.forEach((t) => observed.add(t));
					}
				});
			}
		},
	};
	const events = {
		get: (name) => {
			const set = listeners.get(name);
			return set ? [...set][0] : undefined;
		},
		has: (name) => (listeners.get(name)?.size ?? 0) > 0,
		keys: () =>
			[...listeners.entries()]
				.filter(([, set]) => set.size > 0)
				.map(([name]) => name),
		get size() {
			let total = 0;
			listeners.forEach((set) => {
				total += set.size;
			});
			return total;
		},
		count: (name) => listeners.get(name)?.size ?? 0,
	};
	const host = {
		matches: () => true,
		ownerDocument: { defaultView: view, createElement: makeIndicator },
		appendChild(child) {
			child.isConnected = true;
			directIndicator = child;
		},
		isConnected: true,
		scrollLeft: 4,
		scrollTop: 0,
		clientLeft: 1,
		clientTop: 0,
		querySelectorAll: () => links,
		querySelector: (selector) =>
			selector.startsWith(':scope >')
				? directIndicator
				: nested
					? nestedIndicator
					: directIndicator,
		getBoundingClientRect: () => ({ left: 10, top: 30 }),
		addEventListener(name, listener) {
			if (!listeners.has(name)) listeners.set(name, new Set());
			listeners.get(name).add(listener);
		},
		removeEventListener(name, listener) {
			listeners.get(name)?.delete(listener);
		},
		style: {
			setProperty: (name, value) => styles.set(name, value),
			removeProperty: (name) => styles.delete(name),
		},
		classList: {
			add: (name) => classes.add(name),
			remove: (...names) => names.forEach((name) => classes.delete(name)),
			toggle: (name, on) =>
				on ? classes.add(name) : classes.delete(name),
		},
	};
	return {
		host,
		observers,
		get links() {
			return links;
		},
		observed,
		nestedIndicator,
		get directIndicator() {
			return directIndicator;
		},
		replaceLinks() {
			links = makeLinks();
			if (directIndicator) directIndicator.isConnected = false;
			directIndicator = null;
		},
		styles,
		classes,
		events,
		frames,
		select(index) {
			current = index;
		},
		resize(target = host) {
			observers.forEach((o) => {
				if (!o.disconnected && o.targets.has(target)) o.callback();
			});
		},
		paint() {
			const pending = [...frames.values()];
			frames.clear();
			pending.forEach((callback) => callback());
		},
		get disconnected() {
			return disconnected;
		},
	};
}

test('optional controller aligns the current native link and scrolls only focused links', () => {
	const f = fixture(),
		controller = createSectionNavigation(f.host);
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');
	assert.equal(f.styles.get('--ran-section-indicator-top'), '34px');
	assert.equal(f.styles.get('--ran-section-indicator-width'), '50px');
	f.events.get('focusin')({ target: f.links[1] });
	assert.deepEqual(f.links[1].scrolled, {
		block: 'nearest',
		inline: 'nearest',
	});
	controller.destroy();
	assert.equal(f.disconnected, true);
	assert.equal(f.events.size, 0);
	assert.equal(f.styles.size, 0);
});

test('deferred update keeps the old endpoint through layout paint, including resize callbacks', () => {
	const f = fixture(),
		controller = createSectionNavigation(f.host);
	f.select(1);
	controller.update({ animate: true, afterPaint: true });
	f.resize();
	f.paint();
	f.resize();
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');
	f.paint();
	assert.equal(f.styles.get('--ran-section-indicator-x'), '83px');
	assert.equal(f.classes.has('ran-section-navigation--moving'), true);
});

test('latest committed update wins and cleanup prevents queued or observer writes', () => {
	const f = fixture(),
		controller = createSectionNavigation(f.host);
	f.select(1);
	controller.update({ animate: true, afterPaint: true });
	f.paint();
	f.select(2);
	controller.update({ animate: true, afterPaint: true });
	assert.equal(f.frames.size, 1);
	f.paint();
	f.paint();
	assert.equal(f.styles.get('--ran-section-indicator-x'), '153px');
	controller.update({ animate: true, afterPaint: true });
	f.paint();
	controller.destroy();
	f.paint();
	f.resize();
	controller.update();
	assert.equal(f.frames.size, 0);
	assert.equal(f.styles.size, 0);
	assert.equal(f.classes.size, 0);
});

test('opaque handoff retains rendered position across a new host before animating accepted current', () => {
	const old = fixture(),
		previous = createSectionNavigation(old.host);
	const snapshot = previous.snapshot();
	previous.destroy();
	const next = fixture();
	next.host.getBoundingClientRect = () => ({ left: 20, top: 30 });
	next.select(2);
	const controller = createSectionNavigation(next.host);
	controller.transfer(snapshot);
	assert.equal(next.styles.get('--ran-section-indicator-x'), '13px');
	next.resize();
	next.paint();
	assert.equal(next.styles.get('--ran-section-indicator-x'), '13px');
	next.paint();
	assert.equal(next.styles.get('--ran-section-indicator-x'), '143px');
	assert.equal(next.classes.has('ran-section-navigation--moving'), true);
});

test('PHP nested fallback remains owned by its link while enhancement uses the host', () => {
	const f = fixture({ nested: true });
	const parent = f.nestedIndicator.parentNode;
	const controller = createSectionNavigation(f.host);
	assert.ok(
		f.directIndicator,
		'enhanced indicator must be a direct host child'
	);
	assert.equal(f.nestedIndicator.parentNode, parent);
	f.select(1);
	controller.update();
	assert.equal(f.styles.get('--ran-section-indicator-x'), '83px');
	controller.destroy();
	assert.equal(f.directIndicator, null);
	assert.equal(f.nestedIndicator.parentNode, parent);
});

test('committed link replacements reconcile resize targets and recreate the host indicator', () => {
	const f = fixture();
	const controller = createSectionNavigation(f.host);
	const old = [...f.links];
	f.replaceLinks();
	f.select(1);
	controller.update({ animate: true, afterPaint: true });
	old.forEach((link) => assert.equal(f.observed.has(link), false));
	f.links.forEach((link) => assert.equal(f.observed.has(link), true));
	assert.ok(
		f.directIndicator,
		'replacement content must retain an enhanced indicator'
	);
	f.paint();
	f.paint();
	f.links[1].width = 95;
	f.resize(f.links[1]);
	assert.equal(f.styles.get('--ran-section-indicator-width'), '95px');
	controller.destroy();
	assert.equal(f.observed.size, 0);
});

test('hovering or leaving inactive links never moves or corrupts the active indicator', () => {
	const f = fixture();
	const controller = createSectionNavigation(f.host);
	assert.deepEqual([...f.events.keys()], ['focusin']);
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');
	assert.equal(f.styles.get('--ran-section-indicator-top'), '34px');
	assert.equal(f.styles.get('--ran-section-indicator-width'), '50px');
	assert.equal(f.classes.has('ran-section-navigation--moving'), false);

	// Pointer hover/leave or unrelated observer ticks while hovering inactive links
	// must keep the active indicator pinned to the aria-current="page" destination.
	for (const eventName of [
		'pointerenter',
		'pointerover',
		'mouseover',
		'pointerleave',
		'mouseout',
	]) {
		assert.equal(f.events.has(eventName), false);
	}
	f.resize(f.links[1]);
	f.resize(f.links[2]);
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');
	assert.equal(f.styles.get('--ran-section-indicator-top'), '34px');
	assert.equal(f.styles.get('--ran-section-indicator-width'), '50px');
	assert.equal(f.classes.has('ran-section-navigation--ready'), true);
	assert.equal(f.classes.has('ran-section-navigation--moving'), false);

	// Activating a previously hovered destination still animates cleanly from current.
	f.select(2);
	controller.update({ animate: true });
	assert.equal(f.styles.get('--ran-section-indicator-x'), '153px');
	assert.equal(f.styles.get('--ran-section-indicator-width'), '50px');
	assert.equal(f.classes.has('ran-section-navigation--moving'), true);
	controller.destroy();
});

test('double-initializing disposes the prior controller without leaking listeners or stripping the replacement', () => {
	const f = fixture({ nested: true });
	const first = createSectionNavigation(f.host);
	const firstIndicator = f.directIndicator;
	assert.ok(firstIndicator);
	assert.equal(f.observers.filter((o) => !o.disconnected).length, 1);
	assert.equal(f.events.count('focusin'), 1);

	const second = createSectionNavigation(f.host);
	assert.notEqual(second, first);
	assert.equal(f.observers[0].disconnected, true);
	assert.equal(f.observers.filter((o) => !o.disconnected).length, 1);
	assert.equal(f.events.count('focusin'), 1);
	assert.ok(f.directIndicator);
	assert.notEqual(f.directIndicator, firstIndicator);

	// Stale cleanup from the replaced controller must be a complete no-op.
	first.destroy();
	assert.ok(f.directIndicator);
	assert.equal(f.classes.has('ran-section-navigation--ready'), true);
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');
	assert.equal(f.observers.filter((o) => !o.disconnected).length, 1);
	assert.equal(f.events.count('focusin'), 1);

	second.destroy();
	second.destroy();
	assert.equal(f.directIndicator, null);
	assert.equal(f.disconnected, true);
	assert.equal(f.events.size, 0);
	assert.equal(f.styles.size, 0);
});

test('snapshot returns null when disposed, detached, or when indicator is removed', () => {
	const f = fixture({ nested: true });
	const controller = createSectionNavigation(f.host);
	assert.deepEqual(controller.snapshot(), { left: 30, top: 64, width: 50 });

	f.host.isConnected = false;
	assert.equal(controller.snapshot(), null);
	f.host.isConnected = true;

	f.directIndicator.isConnected = false;
	assert.equal(controller.snapshot(), null);
	f.directIndicator.isConnected = true;

	f.replaceLinks();
	assert.equal(controller.snapshot(), null);

	controller.update();
	assert.deepEqual(controller.snapshot(), { left: 30, top: 64, width: 50 });

	controller.destroy();
	assert.equal(controller.snapshot(), null);
});

test('transfer reconciles a missing indicator before positioning and ignores invalid inputs', () => {
	const f = fixture({ nested: true });
	const controller = createSectionNavigation(f.host);
	const snapshot = controller.snapshot();
	assert.ok(snapshot);

	const order = [];
	const origAppend = f.host.appendChild.bind(f.host);
	f.host.appendChild = (child) => {
		order.push('reconcile');
		return origAppend(child);
	};
	const origSetProperty = f.host.style.setProperty.bind(f.host.style);
	f.host.style.setProperty = (name, value) => {
		if (name === '--ran-section-indicator-x') {
			order.push('position');
		}
		return origSetProperty(name, value);
	};

	f.replaceLinks();
	f.select(2);
	controller.transfer(snapshot);
	assert.deepEqual(order, ['reconcile', 'position']);
	assert.ok(f.directIndicator);
	assert.equal(f.styles.get('--ran-section-indicator-x'), '23px');

	f.paint();
	f.paint();
	assert.equal(f.styles.get('--ran-section-indicator-x'), '153px');
	assert.equal(f.classes.has('ran-section-navigation--moving'), true);

	// Invalid snapshots and disconnected hosts are safely ignored.
	f.styles.clear();
	controller.transfer(null);
	controller.transfer({ left: Number.NaN, top: 0, width: 50 });
	f.host.isConnected = false;
	controller.transfer(snapshot);
	assert.equal(f.styles.size, 0);
	f.host.isConnected = true;

	controller.destroy();
});
