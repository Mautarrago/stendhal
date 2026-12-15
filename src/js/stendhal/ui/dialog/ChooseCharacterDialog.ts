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

import { DialogContentComponent } from "../toolkit/DialogContentComponent";
import { Client } from "../../Client";
import { OutfitPreviewComponent } from "../component/OutfitPreviewComponent";
import { OutfitStore } from "../../data/OutfitStore";
import { marauroa } from "marauroa";

export class ChooseCharacterDialog extends DialogContentComponent {
	private previews: OutfitPreviewComponent[] = [];
	public override onParentClose() {
		for (const preview of this.previews) preview.close();
	}
	constructor(characters: any) {
		super("choose-character-template");
		const entries = Object.entries(characters) as [string, any][];
		for (const type of ["keydown", "keyup", "keypress"]) this.componentElement.addEventListener(type, (event) => event.stopPropagation());
		const list = this.child("#characters")!;
		const form = this.child("#velkron-create-character") as HTMLFormElement;
		const input = this.child("#velkron-character-name") as HTMLInputElement;
		const status = this.child("#velkron-character-status")!;
		const create = this.child("#velkron-new-character") as HTMLAnchorElement;
		const submit = form.querySelector("button[type=submit]") as HTMLButtonElement;
		this.child("#velkron-character-count")!.textContent = entries.length + " de 2 personagens";
		for (const [key, entry] of entries) {
			const attrs = entry.a || {};
			const name = String(attrs.name || key);
			if (!name) continue;
			const button = document.createElement("button");
			button.type = "button";
			button.className = "velkron-character-card";
			const portrait = document.createElement("div");
			portrait.className = "velkron-character-portrait";
			const outfit = attrs.outfit_ext || attrs.outfit;
			if (typeof outfit === "string" && outfit.includes("=")) {
				const preview = new OutfitPreviewComponent();
				this.previews.push(preview);
				preview.componentElement.removeAttribute("id");
				portrait.append(preview.componentElement);
				preview.setOutfit(outfit, typeof attrs.outfit_colors === "string" ? attrs.outfit_colors : undefined);
			} else {
				portrait.textContent = "⚔";
			}
			const title = document.createElement("strong");
			title.textContent = name;
			const level = document.createElement("span");
			level.textContent = attrs.level != null ? "Nível: " + attrs.level : "Personagem";
			const play = document.createElement("span");
			play.className = "velkron-play-label";
			play.textContent = "Jogar";
			button.append(portrait, title, level, play);
			button.addEventListener("click", () => {
				Client.get().chooseCharacter(name);
			});
			list.append(button);
		}
		if (entries.length >= 2) {
			create.hidden = true;
			form.hidden = true;
			status.textContent = "Você atingiu o limite de dois personagens.";
		} else {
			form.hidden = entries.length > 0;
			const preview = new OutfitPreviewComponent();
			this.previews.push(preview);
			preview.componentElement.removeAttribute("id");
			this.child("#velkron-new-preview")!.append(preview.componentElement);
			const controls = this.child("#velkron-outfit-controls")!;
			const parts: [string, string, number][] = [
				["body", "Corpo", 0], ["head", "Rosto", 0], ["hair", "Cabelo", 3],
				["eyes", "Olhos", 0], ["mouth", "Boca", 0], ["dress", "Roupa", 5],
				["hat", "Chapéu", 0], ["mask", "Máscara", 0]
			];
			const selected: Record<string, number> = {};
			const displays: Record<string, HTMLElement> = {};
			const build = () => parts.map(([part]) => part + "=" + selected[part]).join(",");
			const redraw = () => {
				for (const [part] of parts) displays[part].textContent = String(selected[part] + (part === "dress" ? 0 : 1));
				preview.setOutfit(build());
			};
			for (const [part, label, initial] of parts) {
				selected[part] = initial;
				const min = part === "dress" ? 1 : 0;
				const max = OutfitStore.get().count[part] - 1;
				const row = document.createElement("div");
				row.className = "velkron-outfit-row";
				const title = document.createElement("span");
				title.textContent = label;
				const previous = document.createElement("button");
				const next = document.createElement("button");
				previous.type = next.type = "button";
				previous.textContent = "‹";
				next.textContent = "›";
				previous.setAttribute("aria-label", label + " anterior");
				next.setAttribute("aria-label", label + " seguinte");
				const display = document.createElement("span");
				display.className = "velkron-outfit-index";
				displays[part] = display;
				previous.addEventListener("click", () => { selected[part] = selected[part] <= min ? max : selected[part] - 1; redraw(); });
				next.addEventListener("click", () => { selected[part] = selected[part] >= max ? min : selected[part] + 1; redraw(); });
				row.append(title, previous, display, next);
				controls.append(row);
			}
			this.child("#velkron-random-outfit")!.addEventListener("click", () => {
				for (const [part] of parts) {
					const min = part === "dress" ? 1 : 0;
					selected[part] = min + Math.floor(Math.random() * (OutfitStore.get().count[part] - min));
				}
				redraw();
			});
			redraw();
			create.addEventListener("click", (event) => {
				event.preventDefault();
				form.hidden = false;
				input.focus();
			});
			if (!entries.length) status.textContent = "Você ainda não possui personagens. Crie seu primeiro personagem abaixo.";
			form.addEventListener("submit", (event) => {
				event.preventDefault();
				if (submit.disabled) return;
				const name = input.value.trim().toLowerCase();
				if (!/^[a-z]{4,20}$/.test(name)) {
					status.textContent = "Escolha um nome de 4 a 20 letras, sem números, espaços ou acentos.";
					return;
				}
				if (name === Client.get().username) {
					status.textContent = "Escolha um nick diferente do usuário da conta.";
					return;
				}
				submit.disabled = true;
				status.textContent = "Criando personagem...";
				marauroa.clientFramework.createCharacter(name, {_rpclass: "player", outfit_ext: build()});
			});
		}
		this.child("#logout")!.addEventListener("click", () => window.location.assign("/index.html"));
	}
}
