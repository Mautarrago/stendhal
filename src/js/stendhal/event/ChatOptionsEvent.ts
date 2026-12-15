/***************************************************************************
 *                   (C) Copyright 2023-2024 - Stendhal                    *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { Chat } from "../util/Chat";
import { ptKeyword } from "../util/PortugueseBRContent";
import { singletons } from "../SingletonRepo";
import { ChatOptionsDialog } from "../ui/dialog/ChatOptionsDialog";
import { RPEvent } from "marauroa"

import { marauroa } from "marauroa"

/**
 * shows an image for a detail view
 */
export class ChatOptionsEvent extends RPEvent {

	public npc!: string;
	public title?: string;
	public options!: string;

	public execute(entity: any): void {
		if (entity !== marauroa.me) {
			return;
		}

		let optionsList = this['options'].split("\t");
		let message = [];
		for (let optionListEntry of optionsList) {
			let option = optionListEntry.split("|~|");
			if (option[1]) { message.push(option[1]); }
		}

		// update options to be included in keyword shortcuts dialog
		Chat.attending = this['title'] || this['npc'];
		Chat.options = message;

		if (Chat.options.length == 1 && Chat.options[0].toLowerCase() === "hello") {
			// NPC is no longer attending to player
			Chat.attending = undefined;
		}

		// Use only keywords provided by the server; never invent quest replies.
		let panel = document.getElementById("velkron-npc-options");
		if (!panel) {
			panel = document.createElement("div");
			panel.id = "velkron-npc-options";
			document.getElementById("client")!.appendChild(panel);
		}
		panel.replaceChildren();
		panel.classList.toggle("active", !!Chat.attending);
		if (Chat.attending) {
			const heading = document.createElement("strong");
			heading.textContent = Chat.attending;
			panel.appendChild(heading);
			const close = document.createElement("button");
			close.type = "button";
			close.textContent = "Fechar";
			close.onclick = () => panel!.classList.remove("active");
			panel.appendChild(close);
			for (const keyword of Array.from(new Set(Chat.options))) {
				const button = document.createElement("button");
				button.type = "button";
				button.textContent = ptKeyword(keyword);
				button.onclick = () => {
					if (keyword.endsWith("...")) {
						singletons.getChatInput().setText(keyword.replace(/\\.+$/, ""));
					} else {
						marauroa.clientFramework.sendAction({type: "chat", text: keyword} as any);
						singletons.getChatInput().remember(keyword);
					}
				};
				panel.appendChild(button);
			}
		}

		let m = "Chat options for " + this['npc'] + ": " + message.join(", ");
		console.log(m);
		Chat.debug(m);

		// update chat options dialog if it is open
		if (ChatOptionsDialog.isActive()) {
			if (Chat.attending) {
				ChatOptionsDialog.createOptions();
			} else {
				ChatOptionsDialog.closeActiveInstance();
			}
		}
	}

};
