/***************************************************************************
 *                 Copyright © 2022-2024 - Faiumoni e. V.                  *
 ***************************************************************************
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU General Public License as published by  *
 *   the Free Software Foundation; either version 2 of the License, or     *
 *   (at your option) any later version.                                   *
 *                                                                         *
 ***************************************************************************/
package games.stendhal.server.core.engine.generateini;

import java.io.PrintWriter;
import java.text.DateFormat;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;

import marauroa.common.crypto.RSAKey;

/**
 * Class representing the configuration within a server.ini file.
 */
public class ServerIniConfiguration {

	private final DatabaseConfiguration databaseConfiguration;
	private final String gameName = "stendhal";
	private final String databaseImplementation = "games.stendhal.server.core.engine.StendhalPlayerDatabase";
	private final String tcpPort = "32160";
	private final String worldImplementation = "games.stendhal.server.core.engine.StendhalRPWorld";
	private final String ruleprocessorImplementation = "games.stendhal.server.core.engine.StendhalRPRuleProcessor";
	private final String factoryImplementation = "games.stendhal.server.core.engine.StendhalRPObjectFactory";
	private final String turnLength = "300";
	private final String statisticsFilename = "./server_stats.xml";
	private final RSAKey rsakey;
	private final Date generationDate;

	public ServerIniConfiguration(DatabaseConfiguration databaseConfiguration, Integer keySize) {
		this(databaseConfiguration, generateStandardRSAKey(keySize), new Date());
	}

	// Generate independent RSA primes using the JDK provider instead of the legacy slow generator.
	private static RSAKey generateStandardRSAKey(int keySize) {
		try {
			java.security.KeyPairGenerator generator = java.security.KeyPairGenerator.getInstance("RSA");
			generator.initialize(Math.max(2048, keySize));
			java.security.KeyPair pair = generator.generateKeyPair();
			java.security.interfaces.RSAPublicKey pub = (java.security.interfaces.RSAPublicKey) pair.getPublic();
			java.security.interfaces.RSAPrivateKey priv = (java.security.interfaces.RSAPrivateKey) pair.getPrivate();
			return new RSAKey(pub.getModulus(), priv.getPrivateExponent(), pub.getPublicExponent());
		} catch (java.security.GeneralSecurityException ex) {
			throw new IllegalStateException("Unable to initialize RSA key", ex);
		}
	}

	/**
	 * Constructor for testing purposes with fixed {@link RSAKey} and generation {@link Date}.
	 *
	 * @param databaseConfiguration
	 * @param rsakey
	 * @param generationDate
	 */
	ServerIniConfiguration(
			DatabaseConfiguration databaseConfiguration,
			RSAKey rsakey,
			Date generationDate) {
		this.databaseConfiguration = databaseConfiguration;
		this.rsakey = rsakey;
		this.generationDate = generationDate;
	}

	/**
	 * Writes the actual configuration to the given {@link PrintWriter}.
	 * @param out
	 *  The {@link PrintWriter} to write on.
	 */
	public void write(PrintWriter out) {
		final DateFormat format = new SimpleDateFormat("EEE MMM dd HH:mm:ss zzz yyyy", Locale.getDefault());
		out.println("# Generated .ini file for Test Game at " + format.format(this.generationDate));
		out.println("# Database and factory classes. Don't edit.");
		out.println("database_implementation=" + this.databaseImplementation);
		out.println("factory_implementation=" + this.factoryImplementation);
		out.println();
		out.println("# Database information. Edit to match your configuration.");
		databaseConfiguration.write(out);
		out.println();
		out.println("# TCP port stendhald will use. ");
		out.println("tcp_port=" + this.tcpPort);
		// Render requires the embedded HTTP server to listen on all interfaces.
		String port = System.getenv("PORT");
		if (port != null && !port.isEmpty()) {
			out.println("http_host=0.0.0.0");
			out.println("http_port=" + Integer.parseInt(port));
		}
		out.println();
		out.println("# World and RP configuration. Don't edit.");
		out.println("world=" + this.worldImplementation);
		out.println("ruleprocessor=" + this.ruleprocessorImplementation);
		out.println();
		out.println("turn_length=" + this.turnLength);
		out.println();
		out.println("server_typeGame=" + this.gameName);
		out.println("server_name=" + this.gameName + " Marauroa server");
		out.println("server_version=1.41.5");
		out.println("server_contact=https://sourceforge.net/tracker/?atid=514826&group_id=66537&func=browse");
		out.println();
		out.println("# Extensions configured on the server. Enable at will.");
		out.println("#server_extension=xxx");
		out.println("#xxx=some.package.Classname");
		out.println();
		out.println("statistics_filename=" + this.statisticsFilename);
		out.println();
		this.rsakey.print(out);
	}

}
