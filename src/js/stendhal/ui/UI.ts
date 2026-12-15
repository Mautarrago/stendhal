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
