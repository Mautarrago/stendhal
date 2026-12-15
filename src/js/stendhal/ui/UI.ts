/***************************************************************************
 *                (C) Copyright 2015-2024 - Faiumoni e. V.                 *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { marauroa } from "marauroa"
import { stendhal } from "../stendhal";

import { Paths } from "../data/Paths";
import { HeldObjectManager } from "./HeldObject";
import { UIComponentEnum } from "./UIComponentEnum";
import { SoftwareJoystickController } from "./SoftwareJoystickController";
import { ApplicationMenuDialog } from "./dialog/ApplicationMenuDialog";
import { QuickMenu } from "./quickmenu/QuickMenu";
import { QuickMenuButton } from "./quickmenu/QuickMenuButton";
import { Component } from "./toolkit/Component";
import { SingletonFloatingWindow } from "./toolkit/SingletonFloatingWindow";


class UI {

	/** Attribute denoting readiness of display. */
	private static displayReady = false;
	/** Attribute denoting readiness of user. */
	private static userReady = false;

	/** List of registered components. */
	private wellKnownComponents: Map<UIComponentEnum, Component> = new Map();


	/**
	 * Builds and displays a dialog window that is automatically closed if another is opened.
	 *
	 * @param title {string}
	 *   Text displayed in window title bar.
	 * @param contentComponent {ui.toolkit.Component.Component}
	 *   Component containing contents of dialog window.
	 * @param x {number}
	 *   Window positioning on X axis.
	 * @param y {number}
	 *   Window positioning on Y axis.
	 * @return {ui.toolkit.SingletonFloatingWindow.SingletonFloatingWindow}
	 *   New dialog window.
	 */
	public createSingletonFloatingWindow(title: string, contentComponent: Component, x: number, y: number) {
		return new SingletonFloatingWindow(title, contentComponent, x, y);
	}

	/**
	 * Adds a component to list of known components.
	 *
	 * @param key {ui.UIComponentEnum.UIComponentEnum}
	 *   The ID component will be indexed under.
	 * @param component {ui.toolkit.Component.Component}
	 *   The component to be registered.
	 */
	public registerComponent(key: UIComponentEnum, component: Component) {
		this.wellKnownComponents.set(key, component);
	}

	/**
	 * Removes a component from list of known components.
	 *
	 * @param component {ui.toolkit.Component.Component}
	 *   The component to be unregistered.
	 */
	public unregisterComponent(component: Component) {
		for (let entry of this.wellKnownComponents.entries()) {
			if (entry[1] === component) {
				this.wellKnownComponents.delete(entry[0]);
				return;
			}
		}
	}

	/**
	 * Retrieves a registered component.
	 *
	 * @param key {ui.UIComponentEnum.UIComponentEnum}
	 *   Component ID.
	 * @return {ui.toolkit.Component.Component}
	 *   Component instance or `undefined` if ID isn't registered.
	 */
	public get(key: UIComponentEnum): Component|undefined {
		return this.wellKnownComponents.get(key);
	}

	public getPageOffset() {
		const body = document.body;
		const delem = document.documentElement;
		const offsetX = window.pageXOffset || delem.scrollLeft || body.scrollLeft;
		const offsetY = window.pageYOffset || delem.scrollTop || body.scrollTop;

		return {x: offsetX, y: offsetY};
	}

	/**
	 * Creates and displays application menu window.
	 */
	public showApplicationMenu() {
		const dialogState = stendhal.config.getWindowState("menu");
		const menuContent = new ApplicationMenuDialog();
		const menuFrame = ui.createSingletonFloatingWindow("Menu", menuContent, dialogState.x, dialogState.y);
		menuFrame.setId("menu");
		menuContent.setFrame(menuFrame);
	}

	/**
	 * Checks for attribute denoting display has been initialized.
	 *
	 * @return
	 *   `true` if display is initialized and ready.
	 */
	public isDisplayReady(): boolean {
		return UI.displayReady;
	}


	/** Keep the touch client within the visible browser viewport. */

	/** Four manual references to real, currently owned consumables; no new inventory slots. */
	private setupVelkronItemShortcuts(client: HTMLElement) {
		const allowed = new Set<string>(["food|apple|apple","food|lemon|lemon","food|banana|banana","food|cherry|cherry","food|coconut|coconut","food|corn|corn","food|grapes|grapes","food|olive|olive","food|pear|pear","food|pineapple|pineapple","food|pomegranate|pomegranate","food|watermelon|watermelon","food|artichoke|artichoke","food|broccoli|broccoli","food|carrot|carrot","food|cauliflower|cauliflower","food|zucchini|zucchini","food|collard|collard","food|garlic|garlic","food|leek|leek","food|onion|onion","food|lettuce|lettuce","food|spinach|spinach","food|tomato|tomato","food|egg|egg","food|button_mushroom|button mushroom","food|porcini|porcini","food|arctic_char|char","food|cod|cod","food|cod_smoked|smoked cod","food|mackerel|mackerel","food|perch|perch","food|roach|roach","food|clown-fish|clownfish","food|surgeonfish|surgeonfish","food|trout|trout","food|trout_smoked|smoked trout","food|baguette|bread","food|piesmall|pie","food|applepie|apple pie","food|cherrypie|cherry pie","food|fishpie|fish pie","food|crepesuzette|crepes suzette","food|sandwich|sandwich","food|ham_smoked|smoked ham","food|sugar|sugar","food|butter|butter","food|honey|honey","food|icecream|icecream","food|licorice|licorice","food|sausage_on_bun|hotdog","food|cheese_sausage_on_bun|cheeseydog","food|cheesesausage|cheese sausage","food|sausage|sausage","food|tuna_sandwich|tuna sandwich","food|chocolateshake|chocolate shake","food|vanillashake|vanilla shake","food|potato|potato","food|habanero_pepper|habanero pepper","food|pinto_beans|pinto beans","food|cheese|cheese","food|chicken|chicken","food|chocolatebar|chocolate bar","food|fairy_cake|fairy cake","food|ham|ham","food|meat|meat","food|meat_smoked|smoked meat","food|easter_egg|easter egg","food|small_easter_egg|small easter egg","food|grilled_steak|grilled steak","food|pizza|pizza","drink|koboldish_torcibud_mild|mild koboldish torcibud","drink|koboldish_torcibud_strong|strong koboldish torcibud","drink|koboldish_torcibud_vsop|vsop koboldish torcibud","drink|beer|beer","drink|wine|wine","drink|waterbottle|water","drink|pina_colada2|pina colada","drink|tea|tea","drink|milk|milk","drink|minor_potion|minor potion","drink|soup|soup","drink|fish_soup|fish soup","drink|potion|potion","drink|greater_potion|greater potion","drink|mega_potion|mega potion","drink|love_potion|love potion"]);
		const root = document.documentElement;
		const panel = document.createElement("div");
		panel.id = "velkron-item-shortcuts";
		panel.setAttribute("aria-label", "Atalhos de consumíveis");
		const picker = document.createElement("div");
		picker.id = "velkron-item-picker";
		picker.hidden = true;
		const selected: (string | undefined)[] = [undefined, undefined, undefined, undefined];
		let owner = "";
		let editing = false;
		let lastUse = 0;
		const storageKey = () => "velkron.shortcuts.v1." + owner;
		const save = () => {
			if (!owner) { return; }
			try { localStorage.setItem(storageKey(), JSON.stringify(selected)); } catch (_) { /* optional local preferences */ }
		};
		const load = () => {
			selected.fill(undefined);
			if (!owner) { return; }
			try {
				const data = JSON.parse(localStorage.getItem(storageKey()) || "[]");
				if (Array.isArray(data)) {
					for (let i = 0; i < 4; i++) {
						if (typeof data[i] === "string" && allowed.has(data[i])) { selected[i] = data[i]; }
					}
				}
			} catch (_) { /* invalid or unavailable storage */ }
		};
		const slots: HTMLButtonElement[] = [];
		const key = (item: any) => [item["class"], item["subclass"], item["name"]].join("|");
		const current = (): any[] => {
			const player = marauroa.me;
			const bag = player && player["bag"];
			if (!bag) { return []; }
			const list: any[] = [];
			for (let i = 0; i < bag.count(); i++) {
				const item = bag.getByIndex(i);
				if (item && allowed.has(key(item))) { list.push(item); }
			}
			return list;
		};
		const label = (item: any) => String(item.getToolTip ? item.getToolTip() : item["name"]);
		const qty = (item: any) => Math.max(0, Number(item["quantity"] ?? 1) || 0);
		const refresh = () => {
			const player = marauroa.me;
			const name = player ? String(player["name"] || "") : "";
			if (name !== owner) {
				owner = name;
				load();
				lastUse = 0;
				picker.hidden = true;
				editing = false;
				edit.textContent = "Editar";
			}
			const list = current();
			slots.forEach((button, index) => {
				const matches = list.filter(item => key(item) === selected[index]);
				const item = matches[0];
				const count = matches.reduce((sum, entry) => sum + qty(entry), 0);
				button.textContent = item ? String(count) : selected[index] ? "0" : "+";
				button.title = item ? label(item) : selected[index] ? "Sem estoque" : "Adicionar consumível";
				button.setAttribute("aria-label", "Atalho " + (index + 1) + ": " + button.title);
				button.classList.toggle("filled", !!item);
				button.style.backgroundImage = item ? 'url("' + Paths.sprites + '/items/' + item["class"] + '/' + item["subclass"] + '.png")' : "none";
			});
		};
		const choose = (index: number) => {
			picker.replaceChildren();
			const heading = document.createElement("strong");
			heading.textContent = "Escolher item • atalho " + (index + 1);
			picker.appendChild(heading);
			const addButton = (title: string, action: () => void) => {
				const button = document.createElement("button");
				button.type = "button";
				button.textContent = title;
				button.onclick = action;
				picker.appendChild(button);
			};
			const close = () => { picker.hidden = true; };
			addButton("Fechar", close);
			addButton("Remover atalho", () => { selected[index] = undefined; save(); close(); refresh(); });
			const list = current();
			const seen = new Set<string>();
			for (const item of list) {
				const id = key(item);
				if (seen.has(id)) { continue; }
				seen.add(id);
				addButton(label(item), () => {
					if (current().some(entry => key(entry) === id)) { selected[index] = id; save(); }
					close();
					refresh();
				});
			}
			if (!seen.size) {
				const notice = document.createElement("span");
				notice.textContent = "Nenhum alimento ou bebida de recuperação na mochila.";
				picker.appendChild(notice);
			}
			picker.hidden = false;
		};
		const edit = document.createElement("button");
		edit.type = "button";
		edit.className = "velkron-shortcut-edit";
		edit.textContent = "Editar";
		edit.onclick = () => {
			editing = !editing;
			edit.textContent = editing ? "Concluir" : "Editar";
			edit.setAttribute("aria-pressed", String(editing));
			picker.hidden = true;
		};
		for (let i = 0; i < 4; i++) {
			const button = document.createElement("button");
			button.type = "button";
			button.className = "velkron-shortcut";
			button.onclick = () => {
				refresh();
				if (!owner || !marauroa.me || HeldObjectManager.get().heldObject) { return; }
				if (editing || !selected[i]) { choose(i); return; }
				if (!picker.hidden || root.classList.contains("velkron-keyboard")
						|| SoftwareJoystickController.get().isEngaged()
						|| !marauroa.me || Date.now() - lastUse < 350) { return; }
				const item = current().find(entry => key(entry) === selected[i] && qty(entry) > 0);
				if (!item || !marauroa.currentZoneName) { refresh(); return; }
				lastUse = Date.now();
				// Exactly the original bag use action. All effects and permissions remain server-side.
				marauroa.clientFramework.sendAction({
					type: "use", target_path: item.getIdPath(), zone: marauroa.currentZoneName
				});
			};
			panel.appendChild(button);
			slots.push(button);
		}
		panel.appendChild(edit);
		client.appendChild(panel);
		client.appendChild(picker);
		refresh();
		window.setInterval(() => {
			if (root.classList.contains("velkron-mobile") && document.visibilityState === "visible") { refresh(); }
		}, 400);
	}

	private setupVelkronMobileLayout() {
		const root = document.documentElement;
		const canvas = document.getElementById("viewport") as HTMLCanvasElement;
		const client = document.getElementById("client")!;
		const chat = document.getElementById("chat")!;
		const minimap = document.getElementById("minimap")!;
		const minimapParent = minimap.parentNode!;
		const minimapAnchor = document.createComment("minimap desktop position");
		minimapParent.insertBefore(minimapAnchor, minimap);
		const media = window.matchMedia("(pointer: coarse) and (max-width: 1100px), (max-width: 600px)");
		const bar = document.createElement("div");
		bar.id = "velkron-mobile-bar";
		bar.setAttribute("role", "toolbar");
		bar.setAttribute("aria-label", "Controles do jogo");
		const createToggle = (label: string, state: string, other?: string) => {
			const button = document.createElement("button");
			button.type = "button";
			button.textContent = label;
			button.setAttribute("aria-pressed", "false");
			button.addEventListener("click", () => {
				const open = root.classList.toggle(state);
				if (state === "velkron-chat-open") { root.classList.remove("velkron-compose-open"); }
				if (open && other) {
					root.classList.remove(other);
				}
				syncButtons();
				if (state === "velkron-chat-open") {
					window.requestAnimationFrame(() => { chat.scrollTop = chat.scrollHeight; });
					if (!open && document.activeElement === document.getElementById("chatinput")) {
						(document.activeElement as HTMLElement).blur();
					}
				}
				schedule();
			});
			bar.appendChild(button);
			return button;
		};
		const status = createToggle("Status", "velkron-status-open", "velkron-bag-open");
		const bag = createToggle("Mochila", "velkron-bag-open", "velkron-status-open");
		const chatButton = createToggle("Chat", "velkron-chat-open");
		const speech = document.createElement("button");
		speech.type = "button";
		speech.textContent = "Balões";
		speech.setAttribute("aria-pressed", "true");
		speech.addEventListener("click", () => {
			const hidden = root.classList.toggle("velkron-chat-only");
			speech.setAttribute("aria-pressed", String(!hidden));
			syncButtons();
			schedule();
		});
		bar.appendChild(speech);
		const talk = document.createElement("button");
		talk.type = "button";
		talk.textContent = "Falar";
		talk.addEventListener("click", () => {
			document.getElementById("keywords-button")!.click();
		});
		bar.appendChild(talk);
		const menu = document.createElement("button");
		menu.type = "button";
		menu.textContent = "Menu";
		menu.addEventListener("click", () => {
			root.classList.remove("velkron-status-open", "velkron-bag-open");
			syncButtons();
			this.showApplicationMenu();
		});
		bar.appendChild(menu);
		client.appendChild(bar);
		this.setupVelkronItemShortcuts(client);
		const syncButtons = () => {
			status.setAttribute("aria-pressed", String(root.classList.contains("velkron-status-open")));
			bag.setAttribute("aria-pressed", String(root.classList.contains("velkron-bag-open")));
			chatButton.setAttribute("aria-pressed", String(root.classList.contains("velkron-chat-open")));
		};
		let pending = false;
		let wasMobile = false;
		let lastWidth = 0;
		let lastHeight = 0;
		const update = () => {
			pending = false;
			const mobile = media.matches;
			root.classList.toggle("velkron-mobile", mobile);
			const visual = window.visualViewport;
			if (mobile) {
				if (minimap.parentNode !== client) { client.appendChild(minimap); }
				const width = Math.round(visual ? visual.width : window.innerWidth);
				const height = Math.round(visual ? visual.height : window.innerHeight);
				root.style.setProperty("--velkron-width", width + "px");
				root.style.setProperty("--velkron-height", height + "px");
				root.style.setProperty("--velkron-top", Math.round(visual?.offsetTop || 0) + "px");
				root.style.setProperty("--velkron-left", Math.round(visual?.offsetLeft || 0) + "px");
				const typing = document.activeElement === document.getElementById("chatinput");
				root.classList.toggle("velkron-keyboard", typing);
				if (!typing) { root.classList.remove("velkron-compose-open"); }
				const rect = canvas.getBoundingClientRect();
				const w = Math.round(rect.width * 1.28);
				const h = Math.round(rect.height * 1.28);
				syncButtons();
				if (w > 0 && h > 0) {
					if (canvas.width !== w) { canvas.width = w; }
					if (canvas.height !== h) { canvas.height = h; }
				}
				if (w !== lastWidth || h !== lastHeight || !wasMobile) {
					lastWidth = w;
					lastHeight = h;
					this.onDisplayUpdate();
					if (!SoftwareJoystickController.get().isEngaged()) {
						SoftwareJoystickController.get().update();
					}
				}
			} else if (wasMobile) {
				minimapParent.insertBefore(minimap, minimapAnchor.nextSibling);
				root.classList.remove("velkron-status-open", "velkron-bag-open", "velkron-chat-open", "velkron-keyboard");
				root.style.removeProperty("--velkron-width");
				root.style.removeProperty("--velkron-height");
				root.style.removeProperty("--velkron-top");
				root.style.removeProperty("--velkron-left");
				root.classList.remove("velkron-compose-open");
				canvas.width = 640;
				canvas.height = 480;
				syncButtons();
				this.onDisplayUpdate();
				SoftwareJoystickController.get().update();
			}
			wasMobile = mobile;
		};
		const schedule = () => {
			if (!pending) {
				pending = true;
				window.requestAnimationFrame(update);
			}
		};
		// Apply the class before the native quick menu and joystick are positioned.
		root.classList.toggle("velkron-mobile", media.matches);
		window.addEventListener("resize", schedule);
		window.addEventListener("orientationchange", schedule);
		media.addEventListener("change", schedule);
		window.visualViewport?.addEventListener("resize", schedule);
		window.visualViewport?.addEventListener("scroll", schedule);
		document.addEventListener("focusin", (event) => {
			if (media.matches && event.target === document.getElementById("chatinput")) {
				root.classList.add("velkron-keyboard");
			}
			schedule();
		});
		document.addEventListener("focusout", schedule);
		if (typeof ResizeObserver !== "undefined") {
			new ResizeObserver(schedule).observe(canvas);
		}
		schedule();
	}

	/**
	 * Instructions to execute when display initialized.
	 */
	public onDisplayReady() {
		if (UI.displayReady) {
			console.warn("display state was previously set to \"ready\"");
			return;
		}
		UI.displayReady = true;
		this.setupVelkronMobileLayout();

		const chatPanel = this.get(UIComponentEnum.BottomPanel)!;
		chatPanel.refresh();
		chatPanel.setVisible(stendhal.config.getBoolean("chat.visible"));
		// initialize on-screen joystick
		SoftwareJoystickController.get().update();
		QuickMenu.init();

		// update menu buttons
		this.onSoundUpdate();
		this.onMenuUpdate();
	}

	/**
	 * Instructions to execute when display attributes are updated.
	 */
	public onDisplayUpdate() {
		if (!UI.displayReady) {
			console.debug("display not in \"ready\" state");
			return;
		}
		this.get(UIComponentEnum.BottomPanel)!.refresh();
		QuickMenu.refresh();
	}

	/**
	 * Instructions to execute when sound muted state changes.
	 */
	public onSoundUpdate() {
		(this.get(UIComponentEnum.QMSound)! as QuickMenuButton).update();
		document.getElementById("soundbutton")!.textContent = stendhal.config.getBoolean("sound")
				? "🔊" : "🔇";
	}

	/**
	 * Instructions to execute when menu style changes.
	 */
	public onMenuUpdate() {
		switch (stendhal.ui.getMenuStyle()) {
			case "traditional":
				document.getElementById("menupanel")!.style["display"] = "";
				QuickMenu.setVisible(false);
				break;
			case "floating":
				document.getElementById("menupanel")!.style["display"] = "none";
				QuickMenu.setVisible(true);
				break;
		}
	}

	/**
	 * Called when the initial `User` instance is constructed.
	 */
	public onUserReady() {
		if (UI.userReady) {
			// do not repeat instructions intended for call only when user is initially constructed
			return;
		}
		UI.userReady = true;

		// continuous movement server attribute is volatile so that initial state is managed by solely by client
		if (stendhal.config.getBoolean("move.cont")) {
			marauroa.clientFramework.sendAction({
				"type": "move.continuous",
				"move.continuous": ""
			});
		}
	}
}

export let ui = new UI();
